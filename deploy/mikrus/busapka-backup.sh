#!/usr/bin/env bash
# Kopia zapasowa BusApki (uruchamiana przez busapka-backup.timer).
# Baza (pg_dump) + pliki użytkowników (storage/app) → szyfrowanie age → wysyłka rsync przez SSH.
set -euo pipefail
umask 077
# shellcheck disable=SC1091
source /etc/busapka/backup.conf

DIR=/var/backups/busapka
TS="$(date +%Y%m%d-%H%M%S)"
SSH=(ssh -p "$BACKUP_SSH_PORT" -i /root/.ssh/busapka_backup -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o BatchMode=yes)
install -d -m 0700 "$DIR"

log() { echo "[$(date -Is)] $*"; }

log "Zrzut bazy"
runuser -u postgres -- pg_dump --format=custom --compress=6 --no-owner busapka \
  | age -r "$AGE_RECIPIENT" -o "$DIR/db-$TS.dump.age"

log "Pliki użytkowników"
VOL="$(docker volume inspect -f '{{.Mountpoint}}' busapka_storage 2>/dev/null || true)"
if [ -n "$VOL" ] && [ -d "$VOL/app" ]; then
  tar -C "$VOL" -czf - app | age -r "$AGE_RECIPIENT" -o "$DIR/files-$TS.tar.gz.age"
fi

( cd "$DIR" && sha256sum ./*-"$TS".* > "SHA256SUMS-$TS" )

log "Wysyłka"
REMOTE_HOST="${BACKUP_REMOTE%%:*}"; REMOTE_PATH="${BACKUP_REMOTE#*:}"
"${SSH[@]}" "$REMOTE_HOST" "mkdir -p '$REMOTE_PATH'"
rsync -a --chmod=F600 -e "${SSH[*]}" "$DIR"/*-"$TS"* "$BACKUP_REMOTE/"

log "Porządki: lokalnie zostają $KEEP_LOCAL ostatnie, zdalnie $KEEP_REMOTE_DAYS dni"
for prefix in db files SHA256SUMS; do
  # shellcheck disable=SC2012
  ls -1t "$DIR"/"$prefix"-* 2>/dev/null | tail -n +"$((KEEP_LOCAL + 1))" | xargs -r rm -f
done
"${SSH[@]}" "$REMOTE_HOST" "find '$REMOTE_PATH' -maxdepth 1 -type f -mtime +$KEEP_REMOTE_DAYS -delete" \
  || log "UWAGA: nie udało się usunąć starych kopii zdalnie"

log "Kopia zakończona: $TS"
