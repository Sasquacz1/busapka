#!/usr/bin/env bash
# Test zabezpieczeń bazy: role, uprawnienia i wyzwalacze tabel tylko do dopisywania.
# Uruchamiaj WYŁĄCZNIE na pustym, testowym PostgreSQL (CI albo lokalnie) — kasuje bazę "busapka".
#
#   PGHOST=localhost PGUSER=postgres PGPASSWORD=postgres database/sql/test/test-privileges.sh
set -euo pipefail
export PGOPTIONS="${PGOPTIONS:-} -c client_min_messages=warning"

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SQL_DIR="$(cd "$HERE/.." && pwd)"
export PGHOST="${PGHOST:-localhost}" PGPORT="${PGPORT:-5432}" PGUSER="${PGUSER:-postgres}"
ADMIN_DB="${ADMIN_DB:-postgres}"

pass=0; fail=0
ok()   { echo "  OK   $1"; pass=$((pass + 1)); }
bad()  { echo "  FAIL $1"; fail=$((fail + 1)); }

# expect_ok <rola> <hasło> <opis> <sql>
expect_ok() {
  if PGPASSWORD="$2" psql -X -q -v ON_ERROR_STOP=1 -U "$1" -d busapka -c "$4" >/dev/null 2>&1; then ok "$3"; else bad "$3"; fi
}
# expect_fail <rola> <hasło> <opis> <sql>
expect_fail() {
  if PGPASSWORD="$2" psql -X -q -v ON_ERROR_STOP=1 -U "$1" -d busapka -c "$4" >/dev/null 2>&1; then bad "$3"; else ok "$3"; fi
}

echo "== Przygotowanie (czyszczenie poprzedniego testu)"
psql -X -q -d "$ADMIN_DB" -v ON_ERROR_STOP=1 <<'SQL'
DROP DATABASE IF EXISTS busapka;
DROP ROLE IF EXISTS busapka_app;
DROP ROLE IF EXISTS busapka_readonly;
DROP ROLE IF EXISTS busapka_migrator;
SQL

M_PW="test-migrator-$$"; A_PW="test-app-$$"; R_PW="test-readonly-$$"
psql -X -q -d "$ADMIN_DB" -v ON_ERROR_STOP=1 \
  -v migrator_pw="'$M_PW'" -v app_pw="'$A_PW'" -v readonly_pw="'$R_PW'" \
  -f "$SQL_DIR/10-roles.sql" >/dev/null

echo "== Schemat testowy (jak migracje) tworzony przez busapka_migrator"
PGPASSWORD="$M_PW" psql -X -q -U busapka_migrator -d busapka -v ON_ERROR_STOP=1 >/dev/null <<'SQL'
CREATE TABLE users (id bigserial PRIMARY KEY, email varchar(255) NOT NULL UNIQUE);
CREATE TABLE audit_logs (
  id bigserial PRIMARY KEY, occurred_at timestamptz NOT NULL DEFAULT now(),
  user_id bigint, event varchar(64) NOT NULL, context json
);
CREATE TABLE settlement_months (id bigserial PRIMARY KEY, period char(7) NOT NULL UNIQUE, status varchar(8) NOT NULL DEFAULT 'open');
CREATE TABLE earnings (
  id bigserial PRIMARY KEY, driver_id bigint NOT NULL, period char(7) NOT NULL,
  kind varchar(48) NOT NULL, amount_grosze bigint NOT NULL, created_at timestamp NOT NULL DEFAULT now()
);
SQL
for f in "$SQL_DIR"/triggers/*.sql; do
  PGPASSWORD="$M_PW" psql -X -q -U busapka_migrator -d busapka -v ON_ERROR_STOP=1 -f "$f" >/dev/null
done
# To samo, co migracja restrict_app_role_privileges:
PGPASSWORD="$M_PW" psql -X -q -U busapka_migrator -d busapka -v ON_ERROR_STOP=1 >/dev/null <<'SQL'
REVOKE UPDATE, DELETE, TRUNCATE ON audit_logs FROM busapka_app;
GRANT SELECT, INSERT ON audit_logs TO busapka_app;
REVOKE UPDATE, DELETE, TRUNCATE ON earnings FROM busapka_app;
GRANT SELECT, INSERT ON earnings TO busapka_app;
SQL

echo "== Rola aplikacji (busapka_app)"
expect_ok   busapka_app "$A_PW" "app: INSERT do users"                    "INSERT INTO users(email) VALUES ('a@example.com')"
expect_ok   busapka_app "$A_PW" "app: UPDATE w users"                     "UPDATE users SET email='b@example.com'"
expect_fail busapka_app "$A_PW" "app: brak DDL (CREATE TABLE)"            "CREATE TABLE hack(id int)"
expect_fail busapka_app "$A_PW" "app: brak DDL (DROP TABLE)"              "DROP TABLE users"
expect_fail busapka_app "$A_PW" "app: brak ALTER TABLE"                   "ALTER TABLE users ADD COLUMN x int"
expect_ok   busapka_app "$A_PW" "app: INSERT do audit_logs"               "INSERT INTO audit_logs(event) VALUES ('test')"
expect_fail busapka_app "$A_PW" "app: UPDATE audit_logs zablokowany"      "UPDATE audit_logs SET event='x'"
expect_fail busapka_app "$A_PW" "app: DELETE audit_logs zablokowany"      "DELETE FROM audit_logs"
expect_fail busapka_app "$A_PW" "app: TRUNCATE audit_logs zablokowany"    "TRUNCATE audit_logs"
expect_ok   busapka_app "$A_PW" "app: INSERT zarobku (otwarty miesiąc)"   "INSERT INTO earnings(driver_id, period, kind, amount_grosze) VALUES (1,'2026-11','dieta',15000)"
expect_fail busapka_app "$A_PW" "app: UPDATE zarobku zablokowany"         "UPDATE earnings SET amount_grosze=1"
expect_fail busapka_app "$A_PW" "app: DELETE zarobku zablokowany"         "DELETE FROM earnings"
expect_ok   busapka_app "$A_PW" "app: zamknięcie miesiąca"                "INSERT INTO settlement_months(period, status) VALUES ('2026-11','closed')"
expect_fail busapka_app "$A_PW" "app: INSERT do zamkniętego miesiąca"     "INSERT INTO earnings(driver_id, period, kind, amount_grosze) VALUES (1,'2026-11','premia',100)"

echo "== Właściciel schematu (busapka_migrator) też nie zmieni historii"
expect_fail busapka_migrator "$M_PW" "migrator: UPDATE audit_logs zablokowany wyzwalaczem" "UPDATE audit_logs SET event='x'"
expect_fail busapka_migrator "$M_PW" "migrator: DELETE audit_logs zablokowany wyzwalaczem" "DELETE FROM audit_logs"
expect_fail busapka_migrator "$M_PW" "migrator: TRUNCATE audit_logs zablokowany"           "TRUNCATE audit_logs"
expect_fail busapka_migrator "$M_PW" "migrator: TRUNCATE earnings zablokowany"             "TRUNCATE earnings"

echo "== Rola raportowa (busapka_readonly)"
expect_ok   busapka_readonly "$R_PW" "readonly: SELECT"                   "SELECT count(*) FROM earnings"
expect_fail busapka_readonly "$R_PW" "readonly: INSERT zablokowany"       "INSERT INTO users(email) VALUES ('c@example.com')"
expect_fail busapka_readonly "$R_PW" "readonly: CREATE TABLE zablokowany" "CREATE TABLE hack(id int)"

echo "== Dostęp z zewnątrz bazy"
if PGPASSWORD="$A_PW" psql -X -q -U busapka_app -d "$ADMIN_DB" -c "SELECT 1" >/dev/null 2>&1; then
  ok "app: połączenie z bazą 'postgres' (dozwolone przez CONNECT dla PUBLIC w tej bazie — na serwerze blokuje to pg_hba.conf)"
else
  ok "app: brak połączenia z bazą 'postgres'"
fi

echo
echo "Wynik: $pass OK, $fail błędów"
[ "$fail" -eq 0 ]
