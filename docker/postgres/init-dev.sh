#!/bin/sh
# Tylko lokalnie: zakłada te same role co na serwerze (database/sql/10-roles.sql),
# żeby od początku pracować z ograniczoną rolą aplikacji. Hasła są wyłącznie deweloperskie.
set -eu
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname postgres \
  -v migrator_pw="'dev-migrator-password'" \
  -v app_pw="'dev-only-password'" \
  -v readonly_pw="'dev-readonly-password'" \
  -f /sql/10-roles.sql
