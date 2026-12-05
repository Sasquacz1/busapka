#!/usr/bin/env bash
# Krok 6: szyfrowane kopie zapasowe (codziennie) na przestrzeń backupu Mikrusa.
#
#   sudo bash deploy/mikrus/50-backup.sh "age1...(klucz PUBLICZNY)" "user@host:/sciezka" [port_ssh]
#
# Klucz prywatny generujesz na SWOIM komputerze (age-keygen -o busapka-backup-key.txt)
# i trzymasz poza serwerem (menedżer haseł + wydruk w sejfie). Serwer umie kopie tylko
# zaszyfrować — nawet po włamaniu na serwer nie da się nimi odczytać starych kopii.
source "$(dirname "$0")/lib.sh"
require_root
RECIPIENT="${1:-}"; REMOTE="${2:-}"; PORT="${3:-22}"
[[ "$RECIPIENT" =~ ^age1[0-9a-z]{58}$ ]] || die "Podaj klucz publiczny age (zaczyna się od age1)."
[[ "$REMOTE" =~ ^[A-Za-z0-9._-]+@[A-Za-z0-9.-]+:.+$ ]] || die "Podaj cel w formacie user@host:/sciezka"
HERE="$(cd "$(dirname "$0")" && pwd)"

install -d -m 0700 /etc/busapka
cat > /etc/busapka/backup.conf <<EOF
AGE_RECIPIENT=$RECIPIENT
BACKUP_REMOTE=$REMOTE
BACKUP_SSH_PORT=$PORT
KEEP_LOCAL=3
KEEP_REMOTE_DAYS=35
EOF
chmod 0600 /etc/busapka/backup.conf

if [ ! -f /root/.ssh/busapka_backup ]; then
  info "Klucz SSH tylko do wysyłania kopii"
  install -d -m 0700 /root/.ssh
  ssh-keygen -t ed25519 -N "" -C "busapka-backup@$(hostname)" -f /root/.ssh/busapka_backup >/dev/null
fi
warn "Dodaj ten klucz publiczny w przestrzeni backupu (authorized_keys):"
cat /root/.ssh/busapka_backup.pub
HOST="${REMOTE#*@}"; HOST="${HOST%%:*}"
info "Zapisuję odcisk klucza serwera kopii ($HOST) — sprawdź go z panelem Mikrusa:"
ssh-keyscan -p "$PORT" -t ed25519 "$HOST" 2>/dev/null | tee -a /root/.ssh/known_hosts
ssh-keygen -lf <(ssh-keyscan -p "$PORT" -t ed25519 "$HOST" 2>/dev/null) || true

install -m 0750 "$HERE/busapka-backup.sh" /usr/local/sbin/busapka-backup
install -m 0750 "$HERE/busapka-restore-test.sh" /usr/local/sbin/busapka-restore-test
install -m 0644 "$HERE/systemd/busapka-backup.service" /etc/systemd/system/
install -m 0644 "$HERE/systemd/busapka-backup.timer" /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now busapka-backup.timer

info "Gotowe. Pierwsza kopia teraz: sudo systemctl start busapka-backup && journalctl -u busapka-backup"
info "Raz w miesiącu: sudo busapka-restore-test (sprawdza, czy kopię da się odtworzyć)."
