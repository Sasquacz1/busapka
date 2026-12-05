# 06. Wdrożenie na Mikrusie z Cloudflare

Czas: ok. 1–2 godziny. Wszystkie polecenia serwera wykonujesz przez SSH.

## 0. Przygotuj

- **Mikrus 3.0 (2 GB)** na próbę albo **3.5 (4 GB)**, system **Ubuntu 24.04**. Z panelu zapisz: host (`srvXX.mikr.us`), port SSH (`10xxx`), hasło roota z e-maila.
- **Domena w Cloudflare** (serwery nazw domeny wskazują na Cloudflare). Konto Cloudflare z włączonym 2FA.
- Na swoim komputerze (PowerShell):
  ```powershell
  ssh-keygen -t ed25519 -C "busapka-admin"      # klucz do logowania na serwer
  ```
  oraz program **age** (https://github.com/FiloSottile/age/releases) do kluczy kopii zapasowych:
  ```powershell
  age-keygen -o busapka-backup-key.txt          # klucz PRYWATNY — do menedżera haseł, NIE na serwer
  ```
  Klucz publiczny (`age1...`) jest wypisany w pierwszej linii pliku.

> **Uwaga — dane testowe.** Mikrus to kontener LXC, który dzieli jądro systemu z innymi klientami. Na próbę używaj danych fikcyjnych. Przed wprowadzeniem prawdziwych danych kierowców przeczytaj `docs/04-bezpieczenstwo.md` (punkt „Serwer”).

## 1. Pierwsze logowanie i kod na serwerze

```bash
ssh -p 10xxx root@srvXX.mikr.us
mkdir -p /root/.ssh && chmod 700 /root/.ssh
nano /root/.ssh/authorized_keys        # wklej zawartość pliku id_ed25519.pub z komputera
```

Kod — dopóki nie ma GitHuba, wyślij paczkę z komputera:

```powershell
scp -P 10xxx busapka-repo.zip root@srvXX.mikr.us:/root/
```
```bash
apt-get update && apt-get install -y unzip git
mkdir -p /opt/busapka && unzip /root/busapka-repo.zip -d /opt/busapka/ && mv /opt/busapka/busapka /opt/busapka/src
cd /opt/busapka/src
```

Gdy repozytorium będzie na GitHubie: `git clone` z **kluczem wdrożeniowym tylko do odczytu** (`docs/07-github.md`).

## 2. Skrypty — po kolei

```bash
cd /opt/busapka/src
bash deploy/mikrus/00-system.sh admin "ssh-ed25519 AAAA... busapka-admin"   # konto admina, SSH tylko kluczem
#   → w NOWYM oknie sprawdź: ssh -p 10xxx admin@srvXX.mikr.us  (potem dalej jako admin z sudo)
sudo bash deploy/mikrus/10-firewall.sh        # zapora z automatycznym wycofaniem
sudo bash deploy/mikrus/20-docker.sh admin
sudo bash deploy/mikrus/30-postgres.sh 18     # baza bez sieci, role z losowymi hasłami
```

Sprawdź port SSH wewnątrz serwera (`ss -ltnp | grep ssh`). Jeśli to nie 22, uruchom zaporę z `SSH_PORT=xxxx`.

## 3. Cloudflare Tunnel

1. Cloudflare → **Zero Trust → Networks → Tunnels → Create a tunnel** → typ *Cloudflared* → nazwa `busapka`.
2. Skopiuj **token** (długi ciąg z polecenia instalacji) — nie instaluj nic z tej strony, kontener zrobi to sam.
3. **Public hostname**: `app.twojadomena.pl` → typ **HTTP** → URL **`web:8080`**.

Potem na serwerze:

```bash
sudo bash deploy/mikrus/40-app-config.sh https://app.twojadomena.pl
#   wklej token tunelu; podaj obraz cloudflared z konkretną wersją
#   (aktualna wersja: https://github.com/cloudflare/cloudflared/releases)
sudo nano /opt/busapka/.env                    # uzupełnij MAIL_* (dostawca SMTP z UE)
sudo bash deploy/mikrus/deploy.sh              # budowa, migracje, start
```

## 4. Ustawienia Cloudflare (panel domeny)

- **SSL/TLS** → *Edge Certificates*: Always Use HTTPS — włączone; Minimum TLS — 1.2; TLS 1.3 — włączone.
- **Security** → *WAF*: włącz reguły zarządzane dostępne w Twoim planie; *Bots*: Bot Fight Mode.
- **Security** → *WAF → Rate limiting rules* (jeśli plan pozwala): ścieżka zaczyna się od `/login` → np. 10 żądań/min z jednego IP → Block.
- **Caching** → *Cache Rules*: „Bypass cache” dla wszystkiego poza `/build/*`.
- Opcjonalnie **Zero Trust → Access → Applications**: aplikacja `app.twojadomena.pl` z polityką „e-mail z domeny firmy” — ekran logowania BusApki zobaczy tylko ktoś, kto przejdzie Access.

## 5. Pierwsze konto

```bash
cd /opt/busapka/src
sudo docker compose --env-file /opt/busapka/compose.env -f compose.prod.yaml exec app \
  php artisan busapka:create-user ty@firma.pl --name="Imię Nazwisko" --role=owner
```

Otwórz wypisany link, ustaw hasło, potem aplikacja poprowadzi przez włączenie 2FA (passkey albo kod z aplikacji). **Zapisz kody zapasowe.**

## 6. Kopie zapasowe

W panelu Mikrusa sprawdź dane przestrzeni backupu (host, użytkownik, port).

```bash
sudo bash deploy/mikrus/50-backup.sh "age1...(klucz publiczny)" "user@host:/busapka" PORT
#   dodaj wypisany klucz SSH w przestrzeni backupu
sudo systemctl start busapka-backup && sudo journalctl -u busapka-backup -n 30
sudo busapka-restore-test                       # wklej klucz prywatny age (nie jest zapisywany)
```

Test odtworzenia powtarzaj raz w miesiącu.

## 7. Sprawdzenie po wdrożeniu

```bash
sudo ss -ltnp                                   # tylko sshd; brak 80/443/5432
sudo nft list table inet busapka_filter
sudo docker compose --env-file /opt/busapka/compose.env -f compose.prod.yaml ps
curl -sI https://app.twojadomena.pl/login | grep -iE 'strict-transport|content-security|x-frame|cache-control'
```

## Aktualizacje

```bash
cd /opt/busapka/src && sudo bash deploy/mikrus/deploy.sh --pull
```

System, Docker i PostgreSQL aktualizują poprawki bezpieczeństwa automatycznie. Nową główną wersję PostgreSQL (np. 18 → 19) przenosi się świadomie (`pg_upgradecluster`) po wykonaniu kopii.
