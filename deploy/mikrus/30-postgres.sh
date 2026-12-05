#!/usr/bin/env bash
# Krok 4: PostgreSQL poza Dockerem (repozytorium PGDG), dostępny WYŁĄCZNIE przez gniazdo unix.
#
#   sudo bash deploy/mikrus/30-postgres.sh [wersja=18]
#
# Co robi:
#   - instaluje PostgreSQL z apt.postgresql.org (podpisane pakiety, aktualizacje bezpieczeństwa),
#   - wyłącza nasłuch TCP (listen_addresses = ''), logowanie tylko SCRAM-SHA-256,
#   - zakłada role busapka_migrator / busapka_app / busapka_readonly z losowymi hasłami
#     (zapisane w /etc/busapka/secrets, dostęp tylko root),
#   - ustawia małe zużycie pamięci (serwer 2–4 GB).
source "$(dirname "$0")/lib.sh"
require_root
PG_VERSION="${1:-18}"
REPO_DIR="$(cd "$(dirname "$0")/../.." && pwd)"

export DEBIAN_FRONTEND=noninteractive
if ! dpkg -s "postgresql-$PG_VERSION" >/dev/null 2>&1; then
  info "Instalacja PostgreSQL $PG_VERSION (apt.postgresql.org)"
  install -d /usr/share/postgresql-common/pgdg
  curl -fsSL -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc https://www.postgresql.org/media/keys/ACCC4CF8.asc
  # shellcheck disable=SC1091
  . /etc/os-release
  echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt ${VERSION_CODENAME}-pgdg main" \
    > /etc/apt/sources.list.d/pgdg.list
  apt-get update -q
  apt-get -y -q install "postgresql-$PG_VERSION"
fi

CONF_DIR="/etc/postgresql/$PG_VERSION/main"
[ -d "$CONF_DIR" ] || die "Nie znaleziono $CONF_DIR"

info "Konfiguracja: tylko gniazdo unix, SCRAM, logowanie zdarzeń"
install -d -m 0755 "$CONF_DIR/conf.d"
cat > "$CONF_DIR/conf.d/10-busapka.conf" <<'EOF'
# BusApka — PostgreSQL bez nasłuchu sieciowego. Kontenery łączą się przez /var/run/postgresql.
listen_addresses = ''
unix_socket_directories = '/var/run/postgresql'
unix_socket_permissions = 0777          # dostęp i tak wymaga hasła SCRAM (pg_hba.conf)
password_encryption = 'scram-sha-256'
ssl = off                               # brak ruchu sieciowego do szyfrowania

# Pamięć (serwer 2–4 GB, baza współdzieli RAM z aplikacją)
shared_buffers = 256MB
effective_cache_size = 768MB
work_mem = 8MB
maintenance_work_mem = 64MB
max_connections = 60

# Dziennik
log_connections = on
log_disconnections = on
log_line_prefix = '%m [%p] %q%u@%d '
log_min_duration_statement = 2000
log_lock_waits = on
log_statement = 'ddl'

# Kopia zapasowa i odporność
wal_level = replica
EOF

cat > "$CONF_DIR/pg_hba.conf" <<'EOF'
# BusApka — kto może się połączyć. Pierwsza pasująca linia wygrywa.
# TYPE  DATABASE  USER                                           ADDRESS  METHOD
local   all       postgres                                                peer
local   busapka   busapka_migrator,busapka_app,busapka_readonly           scram-sha-256
local   all       all                                                     reject
host    all       all                                            all      reject
EOF
chmod 0640 "$CONF_DIR/pg_hba.conf"
chown postgres:postgres "$CONF_DIR/pg_hba.conf"

systemctl enable postgresql
systemctl restart postgresql

if sudo -u postgres psql -tAc "SELECT 1 FROM pg_roles WHERE rolname='busapka_app'" | grep -q 1; then
  warn "Role BusApki już istnieją — pomijam ich zakładanie."
else
  info "Zakładam role i bazę z losowymi hasłami"
  MIG_PW="$(random_secret 40)"; APP_PW="$(random_secret 40)"; RO_PW="$(random_secret 40)"
  write_secret "$SECRETS_DIR/db_migrator.pw" "$MIG_PW"
  write_secret "$SECRETS_DIR/db_app.pw" "$APP_PW"
  write_secret "$SECRETS_DIR/db_readonly.pw" "$RO_PW"
  sudo -u postgres psql -X -q -v ON_ERROR_STOP=1 \
    -v migrator_pw="'$MIG_PW'" -v app_pw="'$APP_PW'" -v readonly_pw="'$RO_PW'" \
    -f "$REPO_DIR/database/sql/10-roles.sql"
  unset MIG_PW APP_PW RO_PW
  info "Hasła zapisane w $SECRETS_DIR (tylko root)."
fi

info "Sprawdzenie: brak nasłuchu sieciowego PostgreSQL"
if ss -ltnp 2>/dev/null | grep -q postgres; then
  die "PostgreSQL nasłuchuje na porcie TCP — sprawdź konfigurację!"
fi
info "OK — tylko gniazdo unix. Następny krok: deploy/mikrus/40-app-config.sh"
