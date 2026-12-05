<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moduł Kierowcy. Dane wrażliwe (PESEL, numery dokumentów, konto bankowe, telefon)
 * są szyfrowane w aplikacji (cast "encrypted"), więc kolumny mają typ text.
 * Do wyszukiwania po PESEL służy skrót HMAC (pesel_hash), a nie sam numer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('internal_number', 16)->nullable()->unique();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email', 160)->nullable();
            $table->text('phone')->nullable();           // encrypted
            $table->text('pesel')->nullable();           // encrypted
            $table->string('pesel_hash', 64)->nullable()->unique();
            $table->text('bank_account')->nullable();    // encrypted
            $table->string('employment_type', 24)->nullable(); // umowa o pracę, zlecenie, B2B
            $table->string('status', 16)->default('active')->index(); // active|inactive
            $table->date('employed_since')->nullable();
            $table->date('employed_until')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('driver_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();
            $table->string('type', 48); // prawo jazdy, badania lekarskie, psychotesty, karta kierowcy, kod 95
            $table->text('number')->nullable(); // encrypted
            $table->date('valid_until')->nullable()->index();
            $table->string('file_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('vehicle_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();
            $table->timestamp('assigned_from');
            $table->timestamp('assigned_until')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['vehicle_id', 'assigned_until']);
            $table->index(['driver_id', 'assigned_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_assignments');
        Schema::dropIfExists('driver_documents');
        Schema::dropIfExists('drivers');
    }
};
