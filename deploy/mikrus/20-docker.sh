#!/usr/bin/env bash
# Krok 3: Docker Engine z oficjalnego repozytorium Dockera + bezpieczne ustawienia demona.
#
#   sudo bash deploy/mikrus/20-docker.sh <nazwa_admina>
source "$(dirname "$0")/lib.sh"
require_root
ADMIN_USER="${1:-}"

export DEBIAN_FRONTEND=noninteractive
if ! command -v docker >/dev/null 2>&1; then
  info "Instalacja Docker Engine (repozytorium download.docker.com, podpis GPG)"
  install -m 0755 -d /etc/apt/keyrings
  curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
  chmod a+r /etc/apt/keyrings/docker.asc
  # shellcheck disable=SC1091
  . /etc/os-release
  echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu ${VERSION_CODENAME} stable" \
    > /etc/apt/sources.list.d/docker.list
  apt-get update -q
  apt-get -y -q install docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
fi

info "Ustawienia demona Dockera"
install -d -m 0755 /etc/docker
cat > /etc/docker/daemon.json <<'EOF'
{
  "log-driver": "json-file",
  "log-opts": { "max-size": "10m", "max-file": "5" },
  "no-new-privileges": true,
  "live-restore": true,
  "userland-proxy": false,
  "icc": false,
  "default-address-pools": [ { "base": "172.31.0.0/16", "size": 24 } ]
}
EOF

# Docker startuje po PostgreSQL (kontenery montują jego gniazdo /var/run/postgresql).
install -d /etc/systemd/system/docker.service.d
cat > /etc/systemd/system/docker.service.d/10-after-postgresql.conf <<'EOF'
[Unit]
After=postgresql.service
Wants=postgresql.service
EOF
systemctl daemon-reload
systemctl enable docker
systemctl restart docker

if [ -n "$ADMIN_USER" ]; then
  warn "Grupa 'docker' daje uprawnienia równe root. Dodaję $ADMIN_USER tylko dlatego, że jest administratorem."
  usermod -aG docker "$ADMIN_USER"
fi

docker run --rm hello-world >/dev/null && info "Docker działa."
info "Następny krok: deploy/mikrus/30-postgres.sh"
