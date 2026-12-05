<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dziennik audytu tylko do dopisywania.
 * W PostgreSQL wyzwalacze blokują UPDATE, DELETE i TRUNCATE nawet dla właściciela tabeli,
 * a rola aplikacji ma tylko INSERT i SELECT (database/sql/10-roles.sql).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->timestampTz('occurred_at')->useCurrent()->index();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('actor_label', 160)->nullable();
            $table->string('event', 64)->index();
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('context')->nullable();
            $table->index(['subject_type', 'subject_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            // Stały plik z repozytorium (database/sql/triggers), bez danych od użytkownika.
            DB::unprepared((string) file_get_contents(database_path('sql/triggers/audit_logs_append_only.sql'))); // nosemgrep
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS audit_logs_no_truncate ON audit_logs;
                DROP TRIGGER IF EXISTS audit_logs_no_update_delete ON audit_logs;
                DROP FUNCTION IF EXISTS audit_logs_append_only();
            SQL);
        }

        Schema::dropIfExists('audit_logs');
    }
};
