# 04. Bezpieczeństwo

Cel: poziom **OWASP ASVS 5.0 L2**, a dla logowania i sesji — L3. Poniżej co jest zrobione w tym repozytorium (✅), co jest do zrobienia przy budowie modułów (🔜) i co wymaga decyzji lub działania poza kodem (👤).

## Warstwy

### 1. Brzeg sieci — Cloudflare
- ✅ Serwer bez otwartych portów HTTP/HTTPS (Tunnel), PostgreSQL bez nasłuchu TCP.
- 👤 WAF: reguły zarządzane, ochrona przed botami, limit żądań dla `/login` (zakres zależy od planu Cloudflare).
- 👤 Cache tylko dla `/build/*`, reszta „Bypass” (aplikacja i tak wysyła `Cache-Control: no-store`).
- 👤 Opcjonalnie **Cloudflare Access** przed całą aplikacją (logowanie firmowym e-mailem zanim ktokolwiek zobaczy ekran logowania) — dodatkowa warstwa dla aplikacji wewnętrznej.

### 2. Serwer
- ✅ SSH tylko kluczem (ed25519/klucz sprzętowy), bez roota, fail2ban, zapora nftables z bezpiecznikiem.
- ✅ Automatyczne aktualizacje bezpieczeństwa (system, Docker, PostgreSQL).
- ✅ Docker: `no-new-privileges`, logi z rotacją; kontenery bez root, tylko do odczytu, `cap_drop: ALL`, limity pamięci i procesów.
- ✅ Sekrety w plikach `0600` poza repozytorium; migracje osobną rolą bazy.
- 👤 Mikrus to kontener LXC (wspólne jądro z innymi klientami). Na próbę — dobrze. Do produkcji z danymi kierowców rozważ VPS z własnym jądrem (KVM) w UE.

### 3. Aplikacja — logowanie i sesje
- ✅ Hasła: Argon2id, min. 12 znaków, w produkcji sprawdzane w bazie wycieków (HIBP, k-anonimowość).
- ✅ **2FA obowiązkowe dla wszystkich**: passkey (WebAuthn) albo kod TOTP + kody zapasowe. Bez drugiego składnika — tylko ekran ustawień bezpieczeństwa.
- ✅ Ten sam komunikat dla złego e-maila i hasła, zbliżony czas odpowiedzi.
- ✅ Limity: 5 prób/min na konto+IP, 30/min na IP, 5 kodów 2FA/min; dodatkowo nginx 12 żądań/min na IP dla ścieżek logowania.
- ✅ Sesja: ciasteczko `__Host-`, `Secure`, `HttpOnly`, `SameSite=Lax`, szyfrowana; 15 min bezczynności, max 10 h od zalogowania; zmiana hasła wylogowuje inne urządzenia; blokada konta kończy sesję natychmiast.
- ✅ Ponowne podanie hasła przed zmianą ustawień bezpieczeństwa (ważne 15 min).
- ✅ Rejestracja wyłączona; konta zakłada administrator (`busapka:create-user`), użytkownik ustawia hasło jednorazowym linkiem (30 min).

### 4. Aplikacja — dostęp do danych
- ✅ Bramki (Gate) dla każdego uprawnienia, polityki dla każdego modelu, macierz ról w teście.
- ✅ Dane wrażliwe szyfrowane i ukryte przy serializacji (`docs/02-model-danych.md`).
- ✅ Rozliczenia i audyt niezmienialne w trzech warstwach (model, wyzwalacz, uprawnienia bazy) — test `database/sql/test/test-privileges.sh`.
- 🔜 Każdy ekran/akcja modułu: autoryzacja + test „rola bez uprawnienia nie dostaje danych” (lista kontrolna w `docs/03-uprawnienia.md`).
- 🔜 Pobieranie plików: kontroler z polityką, nagłówki `Content-Disposition: attachment`, `X-Content-Type-Options: nosniff`.
- 🔜 Wgrywanie plików: limit rozmiaru, sprawdzenie typu po zawartości, ponowne zapisanie zdjęć (usunięcie EXIF/GPS), skan ClamAV (osobny kontener — gdy pozwoli pamięć).
- 🔜 Eksport CSV: ochrona przed wstrzyknięciem formuł (komórki zaczynające się od `= + - @`).
- 🔜 PWA: service worker nie przechowuje odpowiedzi z danymi (tylko zasoby `/build`).

### 5. Przeglądarka
- ✅ Nagłówki: `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, COOP/CORP, HSTS (produkcja), `Cache-Control: no-store`.
- ✅ CSP z nonce i `strict-dynamic`, `object-src 'none'`, `base-uri 'none'`, `frame-ancestors 'none'`; raporty naruszeń do `storage/logs/security-*.log`.
- 🔜 **Wdrożenie CSP w trzech krokach:**
  1. Start: `CSP_REPORT_ONLY=true` — nic nie blokuje, tylko raportuje.
  2. Po kilku dniach bez naruszeń: `CSP_REPORT_ONLY=false`.
  3. Docelowo: `LIVEWIRE_CSP_SAFE=true` i `CSP_ALLOW_UNSAFE_EVAL=false` (wymaga przejrzenia wyrażeń Alpine w widokach).

### 6. Dane i kopie
- ✅ Codzienna kopia bazy i plików, szyfrowana kluczem publicznym age, wysyłana poza serwer; 35 dni historii.
- ✅ Skrypt testu odtworzenia (`busapka-restore-test`) — 👤 uruchamiaj raz w miesiącu, wynik w `/var/log/busapka-restore-test.log`.
- 👤 Klucz prywatny kopii i `APP_KEY` — w menedżerze haseł właściciela + wydruk w sejfie.

### 7. Proces i łańcuch dostaw
- ✅ CI: testy na PostgreSQL, Larastan, `composer audit`, `npm audit`, Trivy (sekrety, konfiguracja, obraz), Semgrep; akcje przypięte do skrótów commitów; Dependabot.
- ✅ Budowa obrazu przerywana przy znanej podatności w zależnościach PHP.
- 👤 GitHub: 2FA/passkey na koncie, ochrona gałęzi `main`, wymagane CI (`docs/07-github.md`).
- 👤 Przed startem produkcji: zewnętrzny test penetracyjny. **Regulamin Mikrusa zabrania testów penetracyjnych** — test przeprowadź na kopii środowiska u innego dostawcy albo uzyskaj zgodę Mikrusa na piśmie.

## Model zagrożeń (skrót)

| Zagrożenie | Główne zabezpieczenia |
|---|---|
| Przejęcie hasła (phishing, wyciek) | Obowiązkowe 2FA, passkeys odporne na phishing, sprawdzanie wycieków |
| Pracownik widzi więcej niż powinien | Polityki na serwerze, macierz ról w teście, audyt odczytów wrażliwych (🔜) |
| Manipulacja rozliczeniami | Niezmienialne pozycje, zamykanie miesięcy, wyzwalacze, audyt |
| Wyciek bazy | Szyfrowanie pól wrażliwych, brak dostępu sieciowego do bazy, szyfrowane kopie |
| Atak na serwer z internetu | Brak otwartych portów poza SSH (klucze), WAF, aktualizacje automatyczne |
| Złośliwa zależność | Lockfile, audyty w CI i przy budowie, Dependabot, kontenery bez uprawnień |
| Wyciek dokumentów do AI | Import AI tylko dla `orders.edit`, dostawca z umową powierzenia w UE (`docs/05-rodo.md`) |
