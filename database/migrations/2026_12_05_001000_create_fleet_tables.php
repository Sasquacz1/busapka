<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moduł Flota: pojazdy, terminy, historia serwisowa, przebiegi, usterki.
 * Kwoty w groszach (bigint), bez typów zmiennoprzecinkowych.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('registration', 16)->unique();
            $table->string('internal_number', 16)->nullable()->unique();
            $table->string('make', 64);
            $table->string('model', 64);
            $table->string('vin', 17)->nullable()->unique();
            $table->unsignedSmallInteger('production_year')->nullable();
            $table->string('status', 24)->default('available')->index(); // available|on_route|in_service|retired
            $table->unsignedInteger('mileage_km')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('vehicle_deadlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->string('type', 48); // przegląd techniczny, OC/AC, tachograf, serwis okresowy, ...
            $table->date('due_date')->nullable()->index();
            $table->unsignedInteger('due_km')->nullable();
            $table->unsignedSmallInteger('remind_days_before')->default(14);
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('service_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('deadline_id')->nullable()->constrained('vehicle_deadlines')->nullOnDelete();
            $table->string('type', 48);
            $table->date('performed_on');
            $table->unsignedInteger('mileage_km')->nullable();
            $table->string('workshop', 160)->nullable();
            $table->bigInteger('cost_grosze')->nullable();
            $table->text('description')->nullable();
            $table->string('attachment_path')->nullable(); // prywatny dysk, dostęp tylko przez autoryzowany kontroler
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['vehicle_id', 'performed_on']);
        });

        Schema::create('mileage_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('mileage_km');
            $table->date('read_on');
            $table->string('correction_reason', 255)->nullable(); // wymagane, gdy odczyt jest niższy od poprzedniego
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['vehicle_id', 'read_on']);
        });

        Schema::create('defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('priority', 16)->default('medium'); // low|medium|high|critical
            $table->string('status', 16)->default('reported')->index(); // reported|in_repair|fixed
            $table->string('photo_path')->nullable();
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('fixed_in_service_entry_id')->nullable()->constrained('service_entries')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('defects');
        Schema::dropIfExists('mileage_readings');
        Schema::dropIfExists('service_entries');
        Schema::dropIfExists('vehicle_deadlines');
        Schema::dropIfExists('vehicles');
    }
};
