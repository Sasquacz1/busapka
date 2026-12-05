#!/usr/bin/env bash
# Krok 2: zapora (nftables). Przychodzący ruch: tylko SSH. Aplikacja nie potrzebuje
# otwartych portów, bo Cloudflare Tunnel łączy się z serwera na zewnątrz.
#
#   sudo bash deploy/mikrus/10-firewall.sh
#
# Bezpiecznik: reguły są wycofywane automatycznie po 120 s, jeśli nie potwierdzisz,
# że nadal masz dostęp (chroni przed odcięciem się od serwera).
source "$(dirname "$0")/lib.sh"
require_root

SSH_PORT="${SSH_PORT:-22}"   # port SSH wewnątrz serwera (Mikrus przekierowuje na niego swój port 10xxx)

RULES=/etc/nftables.d/busapka.nft
install -d -m 0755 /etc/nftables.d
cat > "$RULES" <<EOF
# BusApka — zapora hosta. Docker zarządza własnymi tabelami (iptables-nft) — ich nie ruszamy.
table inet busapka_filter
delete table inet busapka_filter
table inet busapka_filter {
    set ssh_ratelimit_v4 { type ipv4_addr; flags dynamic, timeout; timeout 1m; }
    set ssh_ratelimit_v6 { type ipv6_addr; flags dynamic, timeout; timeout 1m; }

    chain input {
        type filter hook input priority filter; policy drop;

        iif "lo" accept
        ct state established,related accept
        ct state invalid drop

        # IPv6 nie działa bez ICMPv6 (wykrywanie sąsiadów, routery).
        meta l4proto ipv6-icmp icmpv6 type { nd-neighbor-solicit, nd-neighbor-advert, nd-router-advert, nd-router-solicit, echo-request, packet-too-big, time-exceeded, parameter-problem, destination-unreachable } accept
        meta l4proto icmp icmp type { echo-request, destination-unreachable, time-exceeded } limit rate 10/second accept

        # Ruch z sieci Dockera do hosta (np. DNS) — tylko z prywatnych podsieci Dockera.
        iifname "docker0" accept
        iifname "br-*" accept

        # SSH z limitem nowych połączeń na adres.
        tcp dport $SSH_PORT ct state new add @ssh_ratelimit_v4 { ip saddr limit rate 6/minute } accept
        tcp dport $SSH_PORT ct state new add @ssh_ratelimit_v6 { ip6 saddr limit rate 6/minute } accept

        # Reszta odrzucona (bez odpowiedzi).
    }

    chain forward {
        type filter hook forward priority filter; policy accept;
        # Przekazywanie pakietów kontroluje Docker (DOCKER-USER). Nic nie publikujemy na zewnątrz.
    }
}
EOF

grep -q 'include "/etc/nftables.d/\*.nft"' /etc/nftables.conf 2>/dev/null \
  || printf '\ninclude "/etc/nftables.d/*.nft"\n' >> /etc/nftables.conf

nft -c -f "$RULES" || die "Błąd składni reguł — nic nie zostało zmienione."

info "Wczytuję reguły z bezpiecznikiem (automatyczne wycofanie po 120 s)"
nft -f "$RULES"
( sleep 120; if [ -f /run/busapka-fw-pending ]; then nft delete table inet busapka_filter; echo "Zapora wycofana (brak potwierdzenia)." | wall; fi ) &
touch /run/busapka-fw-pending

warn "Otwórz NOWE okno i sprawdź logowanie SSH. Potem wróć tutaj."
if confirm "Czy nowe połączenie SSH działa?"; then
  rm -f /run/busapka-fw-pending
  systemctl enable nftables
  info "Zapora aktywna i zapisana (przetrwa restart)."
else
  rm -f /run/busapka-fw-pending
  nft delete table inet busapka_filter
  warn "Wycofano reguły. Sprawdź SSH_PORT i uruchom ponownie."
  exit 1
fi

info "Następny krok: deploy/mikrus/20-docker.sh"
