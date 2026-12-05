# Bezpieczeństwo BusApki

## Zgłaszanie problemów

Podejrzenie luki lub wycieku zgłaszaj **bezpośrednio właścicielowi systemu** (nie w publicznym zgłoszeniu ani na czacie grupowym). Opisz, co zauważyłeś, kiedy i jak to powtórzyć. Nie testuj luk na danych produkcyjnych.

## Zasady dla każdego, kto zmienia kod

1. **Żadnych sekretów w repozytorium.** Hasła, tokeny, klucze, pliki `.env`, zrzuty bazy i klucze kopii zapasowych żyją tylko na serwerze (`/opt/busapka`, `/etc/busapka`) i w menedżerze haseł. CI skanuje repozytorium (Trivy, Semgrep).
2. **Domyślnie brak dostępu.** Każdy nowy kontroler, komponent Livewire, eksport i pobranie pliku musi wywołać politykę (`$this->authorize(...)` / `Gate::authorize(...)`). Ukrycie przycisku w widoku to nie jest zabezpieczenie.
3. **Macierz ról** zmienia się tylko razem z `tests/Unit/RolePermissionMatrixTest.php` i `docs/03-uprawnienia.md`.
4. **Nie logujemy** haseł, kodów 2FA, tokenów, treści dokumentów, PESEL ani kwot wynagrodzeń. Do audytu tylko przez `App\Support\Audit::record()`, który czyści wrażliwe pola.
5. **Pliki** (dokumenty kierowców, zdjęcia usterek) tylko na prywatnym dysku, wydawane przez kontroler z polityką — nigdy przez publiczny link.
6. **Zapytania SQL** tylko przez Eloquent / query builder z parametrami. Surowy SQL tylko w migracjach i plikach `database/sql`.
7. **Zależności**: nowe pakiety tylko popularne i utrzymywane; `composer audit` i `npm audit` muszą przechodzić.
8. Zmiany w `main` tylko przez pull request z zielonym CI.

## Rotacja sekretów

| Sekret | Gdzie | Jak zmienić |
|---|---|---|
| `APP_KEY` | `/opt/busapka/.env` | Nowy klucz do `APP_KEY`, stary dopisz do `APP_PREVIOUS_KEYS`, potem ponowne zaszyfrowanie danych. Stary klucz przechowuj, dopóki istnieją kopie nim zaszyfrowane. |
| Hasła ról bazy | `/etc/busapka/secrets` | `ALTER ROLE ... PASSWORD` + aktualizacja pliku + `deploy.sh` |
| Token tunelu | `/opt/busapka/cloudflared.env` | Cloudflare Zero Trust → Tunnel → Refresh token |
| Klucz kopii (age) | tylko offline | Nowa para kluczy, nowy klucz publiczny w `/etc/busapka/backup.conf`; stary prywatny zachowaj do czasu wygaśnięcia starych kopii |

## Incydent — pierwsze kroki

1. Zablokuj konto(a) w panelu administracji (sesje kończą się natychmiast).
2. Wyłącz dostęp z zewnątrz: `docker compose -f compose.prod.yaml stop cloudflared`.
3. Zabezpiecz dowody: `docker compose logs`, `storage/logs`, eksport tabeli `audit_logs`.
4. Zmień sekrety (tabela wyżej), zaktualizuj system, sprawdź kopie.
5. Naruszenie danych osobowych: ocena i ewentualne zgłoszenie do PUODO w ciągu 72 godzin (`docs/05-rodo.md`).
