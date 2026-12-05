<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Odbiera roli aplikacji prawo zmiany i usuwania wierszy w tabelach, które mają być
 * tylko do dopisywania. Działa tylko w PostgreSQL i tylko gdy ustawiono DB_APP_ROLE
 * (produkcja i staging). Wyzwalacze w tych tabelach to druga, niezależna warstwa.
 */
return new class extends Migration
{
    private const APPEND_ONLY_TABLES = ['audit_logs', 'earnings'];

    public function up(): void
    {
        $role = config('busapka.db_app_role');

        if (DB::getDriverName() !== 'pgsql' || ! is_string($role) || $role === '') {
            return;
        }

        if (! preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $role)) {
            throw new RuntimeException('DB_APP_ROLE has an invalid format.');
        }

        foreach (self::APPEND_ONLY_TABLES as $table) {
            // Nazwa roli sprawdzona wyrażeniem regularnym powyżej, tabele to stałe — brak danych od użytkownika.
            DB::statement("REVOKE UPDATE, DELETE, TRUNCATE ON {$table} FROM {$role}"); // nosemgrep
            DB::statement("GRANT SELECT, INSERT ON {$table} TO {$role}"); // nosemgrep
        }
    }

    public function down(): void
    {
        // Celowo pusto: przywrócenie uprawnień do zmian w tabelach audytu wymaga świadomej decyzji DBA.
    }
};
