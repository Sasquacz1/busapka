#!/usr/bin/env bash
# Test odtworzenia kopii (raz w miesiącu i po każdej zmianie schematu).
# Odtwarza najnowszą kopię bazy do tymczasowej bazy busapka_restore_test, sprawdza ją i usuwa.
#
#   sudo busapka-restore-test [plik.dump.age]
#
# Klucz prywatny age wklejasz tylko na czas testu — nie jest zapisywany na dysku.
set -euo pipefail
umask 077
DIR=/var/backups/busapka
FILE="${1:-$(ls -1t "$DIR"/db-*.dump.age 2>/dev/null | head -n1)}"
[ -f "$FILE" ] || { echo "Brak pliku kopii."; exit 1; }
LOG=/var/log/busapka-restore-test.log

echo "Kopia: $FILE"
read -r -s -p "Wklej klucz prywatny age (AGE-SECRET-KEY-...): " KEY; echo
[[ "$KEY" == AGE-SECRET-KEY-* ]] || { echo "To nie jest klucz age."; exit 1; }

DB=busapka_restore_test
runuser -u postgres -- psql -X -q -c "DROP DATABASE IF EXISTS $DB" -c "CREATE DATABASE $DB"
cleanup() { runuser -u postgres -- psql -X -q -c "DROP DATABASE IF EXISTS $DB" >/dev/null 2>&1 || true; }
trap cleanup EXIT

age -d -i <(printf '%s\n' "$KEY") "$FILE" | runuser -u postgres -- pg_restore --no-owner --exit-on-error -d "$DB"
unset KEY

q() { runuser -u postgres -- psql -X -tA -d "$DB" -c "$1"; }
USERS="$(q 'SELECT count(*) FROM users')"
AUDIT="$(q 'SELECT count(*) FROM audit_logs')"
TRIG="$(q "SELECT count(*) FROM pg_trigger WHERE tgname LIKE 'audit_logs_%'")"
MIGR="$(q 'SELECT max(batch) FROM migrations')"

RESULT="OK"
{ [ "$USERS" -ge 1 ] && [ "$TRIG" -ge 2 ]; } || RESULT="BŁĄD"
LINE="$(date -Is) restore-test $RESULT file=$(basename "$FILE") users=$USERS audit=$AUDIT triggers=$TRIG migration_batch=$MIGR"
echo "$LINE" | tee -a "$LOG"
[ "$RESULT" = "OK" ]
