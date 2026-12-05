# BusApka

Zarządzanie flotą i kierowcami dla firmy transportowej: pojazdy, terminy i serwis, kierowcy i dokumenty, zlecenia z giełd, CRM, miesięczne rozliczenia kierowców, analityka.

Stos: **PHP 8.5 · Laravel 13 · Livewire 4 · Tailwind 4 · PostgreSQL 18 · Docker · nginx · Cloudflare Tunnel**.

> Stan: **szkielet produkcyjny** — logowanie z obowiązkowym 2FA (kod z aplikacji lub passkey), role i uprawnienia, model danych, dziennik audytu, konfiguracja serwera. Ekrany modułów powstają na podstawie prototypu (`docs/prototype/BusApka-prototyp.html`).

## Struktura

| Katalog | Zawartość |
|---|---|
| `app/` | Kod aplikacji: role (`Enums`), polityki dostępu (`Policies`), modele, middleware bezpieczeństwa, audyt |
| `database/migrations/` | Schemat bazy |
| `database/sql/` | Role PostgreSQL, wyzwalacze tabel tylko do dopisywania, test uprawnień |
| `docker/`, `Dockerfile`, `compose*.yaml` | Obrazy i uruchamianie (lokalnie i produkcyjnie) |
| `deploy/mikrus/` | Skrypty serwera: utwardzenie, zapora, Docker, PostgreSQL, wdrożenie, kopie zapasowe |
| `.github/` | CI: testy, analiza statyczna, skanowanie podatności i sekretów, Dependabot |
| `docs/` | Dokumentacja (zacznij od `docs/01-architektura.md`) i prototyp UI |

## Uruchomienie lokalne (Windows + Docker Desktop)

```bash
copy .env.example .env                          # Linux/macOS: cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app composer lint           # jednorazowo: formatowanie kodu (Pint)

# Migracje uruchamia rola z prawem zmiany schematu (aplikacja jej nie używa):
docker compose exec -e DB_USERNAME=busapka_migrator -e DB_PASSWORD=dev-migrator-password app php artisan migrate

docker compose run --rm vite npm run build      # albo na żywo: docker compose --profile frontend up vite
docker compose exec app php artisan test

# Pierwsze konto (rejestracja w aplikacji jest wyłączona):
docker compose exec app php artisan busapka:create-user ty@firma.pl --name="Imię Nazwisko" --role=owner
```

Aplikacja: http://localhost:8080 · poczta testowa (linki resetu hasła): http://localhost:8025

Po pierwszym `composer install` zatwierdź w repozytorium pliki `composer.lock` i `package-lock.json` — dzięki nim serwer i CI instalują dokładnie te same, sprawdzone wersje.

## Wysłanie na GitHub

Utwórz **prywatne, puste** repozytorium (bez README), a potem w tym folderze:

```bash
git remote add origin https://github.com/TWOJ-LOGIN/busapka.git
git push -u origin main
```

Ustawienia repozytorium po pierwszym wypchnięciu: `docs/07-github.md`.

## Wdrożenie

Serwer Mikrus + Cloudflare: `docs/06-wdrozenie-mikrus.md` (krok po kroku, ok. 1–2 h).

## Bezpieczeństwo w skrócie

- Logowanie: hasło (Argon2id, min. 12 znaków, sprawdzenie w bazie wycieków) + **obowiązkowy** drugi składnik (passkey albo kod z aplikacji), kody zapasowe, limity prób, blokada konta działa natychmiast.
- Uprawnienia: domyślnie brak dostępu; każda operacja sprawdzana przez politykę na serwerze; macierz ról chroniona testem.
- Dane: PESEL, numery dokumentów i konta bankowe szyfrowane w bazie; dziennik audytu i rozliczenia niezmienialne (aplikacja + wyzwalacze + uprawnienia bazy).
- Serwer: brak otwartych portów HTTP (Cloudflare Tunnel), PostgreSQL bez sieci (gniazdo unix), kontenery bez root i tylko do odczytu, szyfrowane kopie zapasowe z testem odtworzenia.
- Szczegóły i lista otwartych zadań: `docs/04-bezpieczenstwo.md`. Zgłaszanie problemów: `SECURITY.md`.
