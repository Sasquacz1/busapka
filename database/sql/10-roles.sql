-- BusApka — role i uprawnienia w PostgreSQL (uruchamia administrator bazy, raz).
--
-- Uruchomienie (hasła podajesz w terminalu, nie zapisują się w pliku ani w historii):
--   sudo -u postgres psql -v ON_ERROR_STOP=1 \
--     -v migrator_pw="'$(read -rsp 'migrator: ' p; echo $p)'" \
--     -v app_pw="'$(read -rsp 'app: ' p; echo $p)'" \
--     -v readonly_pw="'$(read -rsp 'readonly: ' p; echo $p)'" \
--     -f database/sql/10-roles.sql
-- (Wygodniej: deploy/mikrus/30-postgres.sh, który generuje losowe hasła.)
--
-- Model:
--   busapka_migrator — właściciel schematu, tylko do migracji (DDL). Aplikacja go NIE używa.
--   busapka_app      — rola aplikacji: SELECT/INSERT/UPDATE/DELETE, bez DDL.
--                      W tabelach tylko do dopisywania (audit_logs, earnings) — tylko SELECT/INSERT.
--   busapka_readonly — raporty i analizy: tylko SELECT.

\set ON_ERROR_STOP on

-- Hasła zapisywane jako SCRAM-SHA-256.
SET password_encryption = 'scram-sha-256';

CREATE ROLE busapka_migrator LOGIN PASSWORD :migrator_pw
    NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS CONNECTION LIMIT 5;
CREATE ROLE busapka_app LOGIN PASSWORD :app_pw
    NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS CONNECTION LIMIT 40;
CREATE ROLE busapka_readonly LOGIN PASSWORD :readonly_pw
    NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS CONNECTION LIMIT 5;

-- Limity chroniące przed zawieszeniem się zapytań i blokad.
ALTER ROLE busapka_app SET statement_timeout = '30s';
ALTER ROLE busapka_app SET idle_in_transaction_session_timeout = '60s';
ALTER ROLE busapka_app SET lock_timeout = '10s';
ALTER ROLE busapka_readonly SET statement_timeout = '120s';
ALTER ROLE busapka_readonly SET default_transaction_read_only = on;

CREATE DATABASE busapka OWNER busapka_migrator ENCODING 'UTF8' TEMPLATE template0;

-- Nikt poza wskazanymi rolami nie połączy się z bazą.
REVOKE ALL ON DATABASE busapka FROM PUBLIC;
GRANT CONNECT ON DATABASE busapka TO busapka_migrator, busapka_app, busapka_readonly;

\connect busapka

-- Schemat public należy do migratora; PUBLIC nie może w nim nic tworzyć.
REVOKE ALL ON SCHEMA public FROM PUBLIC;
ALTER SCHEMA public OWNER TO busapka_migrator;
GRANT USAGE ON SCHEMA public TO busapka_app, busapka_readonly;

-- Uprawnienia do tabel tworzonych w przyszłości przez migracje.
ALTER DEFAULT PRIVILEGES FOR ROLE busapka_migrator IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO busapka_app;
ALTER DEFAULT PRIVILEGES FOR ROLE busapka_migrator IN SCHEMA public
    GRANT USAGE, SELECT ON SEQUENCES TO busapka_app;
ALTER DEFAULT PRIVILEGES FOR ROLE busapka_migrator IN SCHEMA public
    GRANT SELECT ON TABLES TO busapka_readonly;
ALTER DEFAULT PRIVILEGES FOR ROLE busapka_migrator IN SCHEMA public
    REVOKE EXECUTE ON FUNCTIONS FROM PUBLIC;
