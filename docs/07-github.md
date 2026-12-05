# 07. GitHub — pierwsze wypchnięcie i ustawienia

## Wypchnięcie

1. Na GitHubie: **New repository** → nazwa `busapka` → **Private** → bez README, .gitignore i licencji.
2. W folderze projektu (Git Bash / PowerShell z zainstalowanym Git):
   ```bash
   git remote add origin https://github.com/TWOJ-LOGIN/busapka.git
   git push -u origin main
   ```
3. Po pierwszym `composer install` / `npm install` dodaj pliki blokad wersji:
   ```bash
   git add composer.lock package-lock.json && git commit -m "Blokada wersji zależności" && git push
   ```

## Ustawienia konta

- **2FA** z passkey albo kluczem sprzętowym (Settings → Password and authentication).
- Klucz SSH do GitHuba osobny od klucza serwera.

## Ustawienia repozytorium

| Gdzie | Co ustawić |
|---|---|
| Settings → Rules → Rulesets → *New branch ruleset* (`main`) | Require a pull request, Require status checks (`Testy (PHP 8.5 + PostgreSQL 18)`, `Podatności w zależnościach`, `Trivy …`, `Semgrep …`), Block force pushes, Restrict deletions |
| Settings → Code security | Dependabot alerts i security updates — włączone; Secret scanning + Push protection — jeśli dostępne w Twoim planie |
| Settings → Actions → General | *Allow select actions*: `actions/*`, `shivammathur/setup-php@*`; Workflow permissions: **Read repository contents** |
| Settings → Deploy keys | Klucz serwera **tylko do odczytu** (`ssh-keygen -t ed25519 -f /root/.ssh/busapka_deploy` na serwerze) |
| Settings → Collaborators | Tylko potrzebne osoby; rola *Write* zamiast *Admin* |

Po pierwszym `composer lint` (formatowanie całego kodu) zmień w `.github/workflows/ci.yml` w zadaniu `style` wartość `continue-on-error` na `false`.

## Dostęp Claude (gdy organizacja pozwoli)

claude.ai → Customize → Connectors → GitHub Integration → Connect, a na GitHubie aplikację Claude zainstaluj z opcją **Only select repositories** → `busapka`.
