# 01. Architektura

## Schemat

```mermaid
flowchart LR
    U[Użytkownik<br/>przeglądarka / PWA] -->|HTTPS| CF[Cloudflare<br/>WAF · DDoS · TLS · cache tylko /build]
    CF -->|Tunnel<br/>połączenie wychodzące z serwera| CFD[cloudflared]
    subgraph S[Serwer Mikrus — Ubuntu 24.04, zapora: tylko SSH]
        subgraph D[Docker — kontenery bez root, tylko do odczytu]
            CFD -->|sieć edge| WEB[nginx<br/>limity, nagłówki]
            WEB -->|sieć backend<br/>FastCGI| APP[PHP-FPM<br/>Laravel 13]
            WK[kolejka] 
            SCH[harmonogram]
        end
        APP -->|gniazdo unix| PG[(PostgreSQL 18<br/>bez nasłuchu TCP)]
        WK --> PG
        SCH --> PG
        BK[busapka-backup<br/>codziennie] --> PG
    end
    BK -->|age + rsync/SSH| BS[(Przestrzeń backupu)]
    APP -->|SMTP TLS| MAIL[Dostawca poczty UE]
```

## Decyzje i powody

| Decyzja | Dlaczego |
|---|---|
| **Laravel 13 + Livewire 4** | Renderowanie po stronie serwera: mało JavaScriptu, mniejsza powierzchnia ataku, gotowe i utrzymywane logowanie (Fortify) z 2FA i passkeys. |
| **PostgreSQL poza Dockerem** | Baza ma własny cykl aktualizacji, kopie i strojenie; restart kontenerów jej nie dotyka. |
| **Połączenie z bazą przez gniazdo unix** | PostgreSQL w ogóle nie nasłuchuje w sieci — nie da się go zaatakować z internetu ani z innej maszyny, a każde połączenie i tak wymaga hasła SCRAM. |
| **Trzy role bazy** | Aplikacja nie może zmieniać schematu ani historii (audyt, rozliczenia). Migracje uruchamia osobna rola, której hasło zna tylko skrypt wdrożenia. |
| **Cloudflare Tunnel** | Serwer nie ma otwartego portu 80/443; ruch dochodzi tylko przez Cloudflare (WAF, ochrona DDoS). Rozwiązuje też brak własnego IPv4 na Mikrusie. |
| **Sesje, cache i kolejka w PostgreSQL** | Bez Redisa: mniej usług do zabezpieczania i aktualizowania, mniejsze zużycie pamięci. Sesje w bazie pozwalają natychmiast wylogować użytkownika wszędzie. |
| **Kontenery tylko do odczytu, bez root, `cap_drop: ALL`** | Nawet po przejęciu procesu PHP nie da się podmienić kodu ani podnieść uprawnień. |
| **Kopie szyfrowane kluczem publicznym (age)** | Serwer potrafi kopie tylko zaszyfrować. Klucz do odczytu jest offline u właściciela. |

## Środowiska

| | Lokalnie (`compose.yaml`) | Produkcja (`compose.prod.yaml`) |
|---|---|---|
| PostgreSQL | kontener `postgres:18`, te same role | na hoście, gniazdo unix |
| Dostęp | `http://localhost:8080` (tylko z Twojego komputera) | `https://` przez Cloudflare |
| Poczta | Mailpit (podgląd w przeglądarce) | SMTP dostawcy z UE |
| Kod | montowany z dysku | zbudowany obraz, tylko do odczytu |

## Wymagania serwera

Pamięć dla wszystkich usług to ok. 1,3–1,5 GB (limity w `compose.prod.yaml`). Na Mikrusie: **3.0 (2 GB)** na próbę, **3.5 (4 GB)** na produkcję z zapasem.
