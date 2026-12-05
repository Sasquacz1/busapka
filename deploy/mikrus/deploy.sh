#!/usr/bin/env bash
# Wdrożenie nowej wersji (także pierwsze).
#
#   sudo bash deploy/mikrus/deploy.sh [--pull]
#
# 1. (opcjonalnie) git pull --ff-only — tylko podpisane/zweryfikowane zmiany z gałęzi main
# 2. budowa obrazów (composer audit zatrzyma budowę przy znanej podatności)
# 3. migracje bazy jako busapka_migrator (aplikacja tej roli nie zna)
# 4. restart usług i sprawdzenie stanu
source "$(dirname "$0")/lib.sh"
require_root
REPO_DIR="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$REPO_DIR" || exit 1

[ -f "$APP_DIR/compose.env" ] || die "Brak $APP_DIR/compose.env — uruchom 40-app-config.sh"
COMPOSE=(docker compose --env-file "$APP_DIR/compose.env" -f compose.prod.yaml)

if [ "${1:-}" = "--pull" ]; then
  info "Pobieram zmiany (tylko fast-forward)"
  git pull --ff-only
fi

info "Budowa obrazów"
"${COMPOSE[@]}" build --pull

info "Migracje bazy (rola busapka_migrator)"
MIG_ENV="$(mktemp)"
chmod 0600 "$MIG_ENV"
trap 'rm -f "$MIG_ENV"' EXIT
printf 'BUSAPKA_SKIP_CACHE=1\nDB_USERNAME=busapka_migrator\nDB_PASSWORD=%s\n' "$(cat "$SECRETS_DIR/db_migrator.pw")" > "$MIG_ENV"
"${COMPOSE[@]}" run --rm --no-deps --env-file "$MIG_ENV" app php artisan migrate --force --no-interaction
rm -f "$MIG_ENV"

info "Uruchamiam usługi"
"${COMPOSE[@]}" up -d --remove-orphans

info "Czekam na zdrowie aplikacji"
for _ in $(seq 1 30); do
  status="$("${COMPOSE[@]}" ps --format '{{.Service}} {{.Health}}' | awk '$1=="app"{print $2}')"
  [ "$status" = "healthy" ] && break
  sleep 2
done
[ "$status" = "healthy" ] || die "Aplikacja nie wystartowała — sprawdź: ${COMPOSE[*]} logs app"

docker image prune -f >/dev/null
info "Wdrożono. Stan usług:"
"${COMPOSE[@]}" ps
