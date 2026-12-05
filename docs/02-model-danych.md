# 02. Model danych

```mermaid
erDiagram
    users ||--o| drivers : "konto kierowcy (opcjonalne)"
    vehicles ||--o{ vehicle_deadlines : terminy
    vehicles ||--o{ service_entries : "historia serwisowa"
    vehicles ||--o{ mileage_readings : przebiegi
    vehicles ||--o{ defects : usterki
    vehicles ||--o{ vehicle_assignments : przydziały
    drivers ||--o{ vehicle_assignments : przydziały
    drivers ||--o{ driver_documents : dokumenty
    clients ||--o{ orders : zlecenia
    orders ||--o{ order_notes : "uwagi (w tym szczególne)"
    drivers ||--o{ earnings : rozliczenia
    orders ||--o{ earnings : "pozycje ze zlecenia"
    earnings ||--o{ earnings : korekty
    settlement_months ||..o{ earnings : "okres (RRRR-MM)"
    users ||--o{ audit_logs : "kto"
```

## Zasady

- **Kwoty** w groszach (`bigint`), nigdy w liczbach zmiennoprzecinkowych. Zlecenia mają kwotę w walucie zlecenia (`rate_minor` + `currency`).
- **Nic nie znika:** pojazdów, kierowców, klientów i zleceń się nie usuwa (polityki zwracają `false`); pojazd się wycofuje, kierowcę dezaktywuje.
- **Rozliczenia są niezmienialne:** błędną pozycję poprawia nowa pozycja z `corrects_id`. Zamknięty miesiąc (`settlement_months.status = closed`) blokuje dopisywanie — w polityce i w wyzwalaczu bazy.
- **Dziennik audytu** (`audit_logs`) tylko do dopisywania — model, wyzwalacz i brak uprawnień roli aplikacji do `UPDATE/DELETE/TRUNCATE`.
- **Podwójne kliknięcie** nie tworzy dwóch pozycji rozliczenia: `earnings.idempotency_key` jest unikalny.

## Dane wrażliwe

| Pole | Ochrona |
|---|---|
| `drivers.pesel`, `drivers.bank_account`, `drivers.phone`, `driver_documents.number` | Szyfrowane w aplikacji (`encrypted`, AES-256 kluczem `APP_KEY`), ukryte przy serializacji, widoczne tylko z polityką `viewSensitive` |
| `drivers.pesel_hash` | HMAC-SHA256 kluczem aplikacji — wyszukiwanie po PESEL bez przechowywania go jawnie |
| `orders.rate_minor`, `earnings.*` | Widoczne tylko z uprawnieniami finansowymi (`viewFinancials`, `fin.view`) |
| Pliki (`*_path`) | Prywatny dysk `storage/app/private`, wydawanie tylko przez kontroler z polityką |
| `users.password` | Argon2id; `two_factor_secret` i kody zapasowe szyfrowane przez Fortify |

> **APP_KEY** szyfruje dane. Jego utrata = utrata PESEL-i, kont bankowych i numerów dokumentów, także w kopiach. Trzymaj go w menedżerze haseł (skrypt `40-app-config.sh` przypomina o tym przy instalacji).
