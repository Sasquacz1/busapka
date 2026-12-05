# 03. Role i uprawnienia

Domyślnie **brak dostępu**. Konto bez roli albo zablokowane nie ma żadnych uprawnień. Nie ma „superadmina” omijającego kontrole — właściciel ma komplet uprawnień, bo tak mówi macierz.

Źródło prawdy: `app/Enums/Role.php`. Test pilnujący macierzy: `tests/Unit/RolePermissionMatrixTest.php`.

| Uprawnienie | Właściciel | Administrator techniczny | Zarządzający flotą | Rozliczenia |
|---|:-:|:-:|:-:|:-:|
| `fleet.view` Flota — podgląd | ✓ | ✓ | ✓ | ✓ |
| `fleet.edit` Flota — edycja | ✓ | | ✓ | |
| `drivers.view` Kierowcy — podgląd | ✓ | ✓ | ✓ | ✓ |
| `drivers.edit` Kierowcy — edycja i dane wrażliwe | ✓ | | ✓ | |
| `orders.view` Zlecenia — podgląd | ✓ | | ✓ | ✓ |
| `orders.edit` Zlecenia — edycja, import AI | ✓ | | ✓ | ✓ |
| `crm.view` Klienci — podgląd | ✓ | | ✓ | ✓ |
| `crm.edit` Klienci — edycja | ✓ | | ✓ | ✓ |
| `fin.view` Finanse — kwoty i zarobki | ✓ | | | ✓ |
| `fin.edit` Finanse — wprowadzanie | ✓ | | | ✓ |
| `fin.close` Finanse — zamykanie miesięcy | ✓ | | | ✓ |
| `fin.export` Finanse — eksport | ✓ | | | ✓ |
| `fin.grant` Finanse — nadawanie dostępu | ✓ | | | |
| `admin.users` Użytkownicy | ✓ | ✓ | | |
| `admin.settings` Ustawienia | ✓ | ✓ | | |
| `audit.view` Dziennik audytu | ✓ | ✓ | | |

## Reguły dodatkowe (polityki)

- **Nadawanie ról** (`UserPolicy::assignRole`): nikt nie zmienia roli samemu sobie; rolę z dostępem do finansów nadaje tylko osoba z `fin.grant`; rolę właściciela — tylko właściciel.
- **Blokada konta**: nie można zablokować siebie; właściciela blokuje tylko właściciel. Zablokowanie kończy sesje natychmiast (middleware `EnsureUserIsActive`).
- **Stawka zlecenia** (`OrderPolicy::viewFinancials`): osoby wprowadzające zlecenia (`orders.edit`) i dział rozliczeń (`fin.view`).
- **Rozliczenia**: dopisywanie tylko do otwartego miesiąca; ponowne otwarcie miesiąca — tylko z `fin.grant`.
- **Dane wrażliwe kierowcy** (PESEL, konto, numery dokumentów): tylko `drivers.edit`.
- **2FA**: wszystkie role. Bez skonfigurowanego drugiego składnika użytkownik widzi tylko ustawienia bezpieczeństwa.

## Jak dodać nowy ekran (lista kontrolna)

1. Trasa w grupie `['auth', 'verified', '2fa']`.
2. W kontrolerze/komponencie `Gate::authorize('viewAny', Model::class)` (albo odpowiednia metoda polityki) — także w akcjach Livewire, nie tylko w `mount()`.
3. Zapytania zwracają tylko pola, które dana rola może zobaczyć (kwoty, dane wrażliwe).
4. Zmiana danych → `Audit::record(...)`.
5. Test: każda rola bez uprawnienia dostaje 403 i **nie dostaje danych**.
