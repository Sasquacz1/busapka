<?php

/*
|--------------------------------------------------------------------------
| Ustawienia bezpieczeństwa BusApki
|--------------------------------------------------------------------------
| Wartości domyślne są bezpieczne. Zmieniaj je świadomie i opisz zmianę w PR.
*/

return [

    // Drugi składnik (kod z aplikacji albo passkey) jest obowiązkowy dla każdego konta.
    'require_second_factor' => true,

    // Sesja kończy się po tylu minutach od zalogowania, nawet gdy użytkownik jest aktywny.
    // (Wygaśnięcie po bezczynności ustawia SESSION_LIFETIME.)
    'session_absolute_minutes' => (int) env('BUSAPKA_SESSION_ABSOLUTE_MINUTES', 600),

    'csp' => [
        'enabled' => (bool) env('CSP_ENABLED', true),

        // Pierwsze wdrożenie: tylko raportowanie naruszeń (storage/logs/security-*.log).
        // Gdy przez kilka dni nie ma naruszeń, ustaw CSP_REPORT_ONLY=false.
        'report_only' => (bool) env('CSP_REPORT_ONLY', true),

        // Alpine/Livewire bez trybu CSP-safe potrzebują 'unsafe-eval'.
        // Docelowo: LIVEWIRE_CSP_SAFE=true i CSP_ALLOW_UNSAFE_EVAL=false.
        'allow_unsafe_eval' => (bool) env('CSP_ALLOW_UNSAFE_EVAL', true),

        'report_uri' => '/csp-report',
    ],

    // Rola PostgreSQL, z której działa aplikacja (bez prawa zmiany schematu).
    // Migracje uruchamia osobna rola (busapka_migrator) — patrz database/sql/README.md.
    'db_app_role' => env('DB_APP_ROLE'),

    'hsts' => [
        'enabled' => (bool) env('HSTS_ENABLED', env('APP_ENV') === 'production'),
        'max_age' => 63072000, // 2 lata
        'include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', false),
    ],

];
