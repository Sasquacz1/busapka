#!/bin/sh
# Start kontenera aplikacji: sprawdzenie konfiguracji i cache Laravela, potem właściwe polecenie.
set -eu

cd /var/www/html

if [ ! -f .env ]; then
  echo "BŁĄD: brak pliku .env (zamontuj /opt/busapka/.env jako /var/www/html/.env:ro)" >&2
  exit 1
fi

# Odmowa startu z niebezpieczną konfiguracją produkcyjną.
if grep -Eq '^APP_ENV=production' .env; then
  if grep -Eq '^APP_DEBUG=(true|1)' .env; then
    echo "BŁĄD: APP_DEBUG=true w produkcji jest zabronione." >&2
    exit 1
  fi
  if ! grep -Eq '^APP_KEY=base64:.{40,}' .env; then
    echo "BŁĄD: brak poprawnego APP_KEY." >&2
    exit 1
  fi
fi

# Cache tylko dla procesów długożyjących (FPM, kolejka, harmonogram).
# Jednorazowe polecenia (np. migracje) czytają konfigurację na bieżąco.
if [ "${BUSAPKA_SKIP_CACHE:-0}" != "1" ]; then
  php artisan config:cache --no-ansi -q
  php artisan route:cache --no-ansi -q
  php artisan view:cache --no-ansi -q
  php artisan event:cache --no-ansi -q
fi

exec "$@"
