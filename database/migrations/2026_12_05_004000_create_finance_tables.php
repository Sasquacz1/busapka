<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rozliczenia kierowców. Pozycje zarobków są niezmienialne:
 * błąd poprawia się nową pozycją korygującą (corrects_id), a nie edycją.
 * Zamknięty miesiąc blokuje dopisywanie pozycji (polityka + wyzwalacz w PostgreSQL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_months', function (Blueprint $table) {
            $table->id();
            $table->char('period', 7)->unique(); // RRRR-MM
            $table->string('status', 8)->default('open'); // open|closed
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();
            $table->char('period', 7)->index(); // RRRR-MM
            $table->string('kind', 48); // stawka dzienna, dieta, premia, potrącenie, korekta...
            $table->string('description', 255)->nullable();
            $table->bigInteger('amount_grosze');
            $table->string('source', 16)->default('manual'); // manual|order|routes
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('corrects_id')->nullable()->constrained('earnings')->restrictOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique(); // chroni przed podwójnym zapisem
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['driver_id', 'period']);
        });

        if (DB::getDriverName() === 'pgsql') {
            // Stały plik z repozytorium (database/sql/triggers), bez danych od użytkownika.
            DB::unprepared((string) file_get_contents(database_path('sql/triggers/earnings_guard.sql'))); // nosemgrep
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS earnings_no_truncate ON earnings;
                DROP TRIGGER IF EXISTS earnings_guard_trg ON earnings;
                DROP FUNCTION IF EXISTS earnings_guard();
            SQL);
        }

        Schema::dropIfExists('earnings');
        Schema::dropIfExists('settlement_months');
    }
};
