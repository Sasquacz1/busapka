# 05. RODO — notatka robocza

> To nie jest porada prawna. Dokument porządkuje fakty dla firmy i ewentualnie jej prawnika / IOD.

## Jakie dane osobowe przetwarzamy

| Kategoria | Przykłady | Podstawa (do potwierdzenia) | Kto widzi |
|---|---|---|---|
| Pracownicy biura (użytkownicy) | imię i nazwisko, e-mail, logi logowania, IP | umowa / prawnie uzasadniony interes (bezpieczeństwo) | administratorzy, audyt |
| Kierowcy | dane kontaktowe, PESEL, nr dokumentów, badania, konto bankowe, zarobki | umowa, obowiązki prawne (prawo pracy, przepisy transportowe) | role wg `docs/03-uprawnienia.md` |
| Klienci (osoby kontaktowe) | imię, e-mail, telefon | prawnie uzasadniony interes / umowa | flota, rozliczenia |
| Zlecenia | adresy załadunku, czasem nazwiska i telefony osób na miejscu | umowa przewozu | flota, rozliczenia |

## Podmioty przetwarzające (umowy powierzenia — DPA)

| Dostawca | Rola | Lokalizacja danych | Do zrobienia |
|---|---|---|---|
| Mikrus (serwer) | hosting aplikacji, bazy i kopii | Finlandia (centrum danych Hetzner) | sprawdzić regulamin / zawrzeć umowę powierzenia |
| Cloudflare | WAF, tunel — **odszyfrowuje ruch** | sieć globalna | zaakceptować DPA Cloudflare, ująć w rejestrze |
| Dostawca poczty (SMTP) | linki resetu hasła, powiadomienia | wybrać dostawcę z UE | DPA |
| Dostawca AI (import zleceń) | odczyt dokumentów z giełd | **tylko dostawca z przetwarzaniem w UE i bez trenowania na danych** | DPA, ocena ryzyka przed włączeniem |
| GitHub | kod źródłowy (bez danych osobowych) | USA | nie umieszczać w repozytorium danych osobowych ani zrzutów bazy |

## Zasady w aplikacji

- Minimalizacja: tylko pola potrzebne do pracy; PESEL i konto bankowe tylko gdy wymagane.
- Szyfrowanie pól wrażliwych, ograniczony dostęp (role), audyt dostępu i zmian.
- Import AI: człowiek zatwierdza każde pole; dokument trafia do AI tylko po świadomym kliknięciu; nie wysyłamy danych kierowców.
- Retencja (do ustalenia z księgową / prawnikiem): np. rozliczenia — okres wymagany przepisami podatkowymi i pracowniczymi; logi logowania — 12 miesięcy; kopie — 35 dni.
- Prawa osób: eksport danych kierowcy, sprostowanie; usunięcie — tam, gdzie nie blokują tego obowiązki prawne.

## Naruszenie

Ocena ryzyka i — jeśli wymagane — zgłoszenie do PUODO w ciągu 72 godzin od wykrycia. Procedura techniczna: `SECURITY.md` → „Incydent”.
