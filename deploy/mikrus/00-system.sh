#!/usr/bin/env bash
# Krok 1: podstawowe zabezpieczenie świeżego serwera (Ubuntu 24.04 na Mikrusie).
#
#   Uruchom jako root PO zalogowaniu się kluczem SSH (najpierw: ssh-copy-id -p <port> root@<host>).
#   sudo bash deploy/mikrus/00-system.sh <nazwa_admina> "<twój klucz publiczny ssh-ed25519 ...>"
#
# Co robi:
#   - zakłada konto administratora z sudo i Twoim kluczem SSH,
#   - SSH: tylko klucze, bez logowania roota, max 3 próby, tylko konto administratora,
#   - automatyczne aktualizacje bezpieczeństwa (z restartem usług),
#   - fail2ban dla SSH,
#   - strefa czasowa Europe/Warsaw, podstawowe narzędzia.
source "$(dirname "$0")/lib.sh"
require_root

ADMIN_USER="${1:-}"
ADMIN_KEY="${2:-}"
[ -n "$ADMIN_USER" ] && [ -n "$ADMIN_KEY" ] || die "Użycie: $0 <nazwa_admina> \"<klucz publiczny SSH>\""
[[ "$ADMIN_USER" =~ ^[a-z][a-z0-9_-]{2,31}$ ]] || die "Nieprawidłowa nazwa użytkownika."
[[ "$ADMIN_KEY" =~ ^(ssh-ed25519|sk-ssh-ed25519@openssh.com|ecdsa-sha2-nistp256|sk-ecdsa-sha2-nistp256@openssh.com)\  ]] \
  || die "Podaj klucz ed25519 albo klucz sprzętowy (sk-*). Klucze RSA nie są akceptowane."

info "Aktualizacja systemu"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get -y -q full-upgrade
apt-get -y -q install --no-install-recommends \
  sudo curl ca-certificates gnupg openssl age rsync nftables fail2ban \
  unattended-upgrades apt-listchanges needrestart jq

info "Strefa czasowa"
timedatectl set-timezone Europe/Warsaw 2>/dev/null || ln -sf /usr/share/zoneinfo/Europe/Warsaw /etc/localtime

info "Konto administratora: $ADMIN_USER"
if ! id "$ADMIN_USER" >/dev/null 2>&1; then
  adduser --disabled-password --gecos "" "$ADMIN_USER"
fi
usermod -aG sudo "$ADMIN_USER"
install -d -m 0700 -o "$ADMIN_USER" -g "$ADMIN_USER" "/home/$ADMIN_USER/.ssh"
grep -qxF "$ADMIN_KEY" "/home/$ADMIN_USER/.ssh/authorized_keys" 2>/dev/null \
  || printf '%s\n' "$ADMIN_KEY" >> "/home/$ADMIN_USER/.ssh/authorized_keys"
chown "$ADMIN_USER:$ADMIN_USER" "/home/$ADMIN_USER/.ssh/authorized_keys"
chmod 0600 "/home/$ADMIN_USER/.ssh/authorized_keys"

if ! passwd -S "$ADMIN_USER" | grep -q ' P '; then
  warn "Ustaw hasło dla $ADMIN_USER (potrzebne do sudo, NIE do logowania SSH):"
  passwd "$ADMIN_USER"
fi

info "SSH: tylko klucze"
cat > /etc/ssh/sshd_config.d/10-busapka.conf <<EOF
# BusApka — utwardzenie SSH
PermitRootLogin no
PasswordAuthentication no
KbdInteractiveAuthentication no
PubkeyAuthentication yes
AuthenticationMethods publickey
PermitEmptyPasswords no
MaxAuthTries 3
MaxSessions 4
LoginGraceTime 30
ClientAliveInterval 300
ClientAliveCountMax 2
X11Forwarding no
AllowAgentForwarding no
AllowTcpForwarding local
PermitTunnel no
AllowUsers $ADMIN_USER
PubkeyAcceptedAlgorithms ssh-ed25519,sk-ssh-ed25519@openssh.com,ecdsa-sha2-nistp256,sk-ecdsa-sha2-nistp256@openssh.com
EOF
sshd -t || die "Błąd w konfiguracji SSH — nic nie zostało przeładowane."

warn "Za chwilę SSH przestanie przyjmować hasła i logowanie roota."
warn "NIE zamykaj tej sesji. W drugim oknie sprawdź: ssh -p <port> $ADMIN_USER@<host>"
if confirm "Przeładować SSH teraz?"; then
  systemctl reload ssh 2>/dev/null || systemctl reload sshd
  info "SSH przeładowane. Sprawdź logowanie w nowym oknie, zanim zamkniesz to."
else
  warn "Pominięto. Przeładuj później: systemctl reload ssh"
fi

info "Automatyczne aktualizacje bezpieczeństwa"
cat > /etc/apt/apt.conf.d/20auto-upgrades <<'EOF'
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
APT::Periodic::AutocleanInterval "7";
EOF
cat > /etc/apt/apt.conf.d/52busapka-unattended <<'EOF'
Unattended-Upgrade::Allowed-Origins {
    "${distro_id}:${distro_codename}-security";
    "${distro_id}ESMApps:${distro_codename}-apps-security";
    "${distro_id}ESM:${distro_codename}-infra-security";
    "Docker:${distro_codename}";
    "apt.postgresql.org:${distro_codename}-pgdg";
};
Unattended-Upgrade::Remove-Unused-Dependencies "true";
Unattended-Upgrade::Automatic-Reboot "false";
EOF
sed -i 's/^#\?\$nrconf{restart}.*/$nrconf{restart} = '"'"'a'"'"';/' /etc/needrestart/needrestart.conf 2>/dev/null || true
systemctl enable --now unattended-upgrades

info "fail2ban dla SSH"
cat > /etc/fail2ban/jail.d/busapka.local <<'EOF'
[DEFAULT]
banaction = nftables-multiport
banaction_allports = nftables-allports
bantime = 1h
bantime.increment = true
bantime.maxtime = 1w
findtime = 10m
maxretry = 4

[sshd]
enabled = true
backend = systemd
EOF
systemctl enable fail2ban
systemctl restart fail2ban

info "Gotowe. Następny krok: deploy/mikrus/10-firewall.sh"
