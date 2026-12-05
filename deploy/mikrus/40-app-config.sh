#!/usr/bin/env bash
# Krok 5: konfiguracja aplikacji na serwerze (sekrety poza repozytorium).
#
#   sudo bash deploy/mikrus/40-app-config.sh https://app.twojadomena.pl
#
# Tworzy:
#   /opt/busapka/.env             — konfiguracja aplikacji (root:82, 0640; 82 = www-data w kontenerze)
#   /opt/busapka/cloudflared.env  — token tunelu Cloudflare (root, 0600)
#   /opt/busapka/compose.env      — wersje obrazów (np. cloudflared)
source "$(dirname "$0")/lib.sh"
require_root
APP_URL="${1:-}"
[[ "$APP_URL" =~ ^https://[a-z0-9.-]+$ ]] || die "Podaj adres aplikacji, np. https://app.twojadomena.pl"
REPO_DIR="$(cd "$(dirname "$0")/../.." && pwd)"

[ -f "$SECRETS_DIR/db_app.pw" ] || die "Brak hasła bazy — najpierw uruchom 30-postgres.sh"
install -d -m 0755 "$APP_DIR"

if [ -f "$APP_DIR/.env" ]; then
  warn "$APP_DIR/.env już istnieje — nie nadpisuję (klucz APP_KEY szyfruje dane w bazie!)."
else
  info "Generuję $APP_DIR/.env"
  APP_KEY="base64:$(openssl rand -base64 32)"
  PASSKEY_SECRET="$(random_secret 48)"
  DB_PW="$(cat "$SECRETS_DIR/db_app.pw")"
  umask 027
  sed -e "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" \
      -e "s|^APP_URL=.*|APP_URL=${APP_URL}|" \
      -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PW}|" \
      -e "s|^PASSKEYS_USER_HANDLE_SECRET=.*|PASSKEYS_USER_HANDLE_SECRET=${PASSKEY_SECRET}|" \
      "$REPO_DIR/deploy/env.production.example" > "$APP_DIR/.env"
  chown root:82 "$APP_DIR/.env"
  chmod 0640 "$APP_DIR/.env"
  unset APP_KEY PASSKEY_SECRET DB_PW
  write_secret "$SECRETS_DIR/app_key.backup" "$(grep '^APP_KEY=' "$APP_DIR/.env" | cut -d= -f2-)"
  warn "ZAPISZ APP_KEY w menedżerze haseł (sudo cat $SECRETS_DIR/app_key.backup)."
  warn "Bez niego zaszyfrowanych danych (PESEL, konta bankowe) nie da się odczytać nawet z kopii zapasowej."
  warn "Uzupełnij ustawienia poczty (MAIL_*) w $APP_DIR/.env."
fi

if [ ! -f "$APP_DIR/cloudflared.env" ]; then
  info "Token tunelu Cloudflare (Zero Trust → Networks → Tunnels → Twój tunel → token)"
  read -r -s -p "Wklej token (nie będzie widoczny): " TOKEN; echo
  [ -n "$TOKEN" ] || die "Pusty token."
  write_secret "$APP_DIR/cloudflared.env" "TUNNEL_TOKEN=${TOKEN}"
  unset TOKEN
fi

if [ ! -f "$APP_DIR/compose.env" ]; then
  read -r -p "Obraz cloudflared z wersją (np. cloudflare/cloudflared:2026.11.0): " CF_IMAGE
  [[ "$CF_IMAGE" =~ ^cloudflare/cloudflared:[0-9]{4}\.[0-9]+\.[0-9]+$ ]] || die "Podaj konkretną wersję, nie 'latest'."
  printf 'CLOUDFLARED_IMAGE=%s\nBUSAPKA_ENV_FILE=%s/.env\nBUSAPKA_TUNNEL_ENV=%s/cloudflared.env\n' \
    "$CF_IMAGE" "$APP_DIR" "$APP_DIR" > "$APP_DIR/compose.env"
  chmod 0644 "$APP_DIR/compose.env"
fi

info "Konfiguracja gotowa. Następny krok: deploy/mikrus/deploy.sh"
