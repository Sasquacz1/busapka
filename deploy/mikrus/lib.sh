#!/usr/bin/env bash
# Wspólne funkcje skryptów wdrożeniowych (dołączane przez "source").
set -euo pipefail

info()  { printf '\033[1;34m==>\033[0m %s\n' "$*"; }
warn()  { printf '\033[1;33mUWAGA:\033[0m %s\n' "$*" >&2; }
die()   { printf '\033[1;31mBŁĄD:\033[0m %s\n' "$*" >&2; exit 1; }

require_root() {
  [ "$(id -u)" -eq 0 ] || die "Uruchom jako root (sudo $0)."
}

confirm() {
  local answer
  read -r -p "$1 [t/N] " answer
  [[ "$answer" =~ ^[tTyY]$ ]]
}

# Losowe hasło bez znaków kłopotliwych w plikach .env i URL-ach.
random_secret() {
  openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c "${1:-40}"
}

# Zapis sekretu do pliku dostępnego tylko dla root.
write_secret() {
  local file="$1" value="$2"
  install -d -m 0700 -o root -g root "$(dirname "$file")"
  umask 077
  printf '%s' "$value" > "$file"
  chmod 0600 "$file"
}

# shellcheck disable=SC2034 # używane przez skrypty, które dołączają lib.sh
SECRETS_DIR=/etc/busapka/secrets
# shellcheck disable=SC2034
APP_DIR=/opt/busapka
