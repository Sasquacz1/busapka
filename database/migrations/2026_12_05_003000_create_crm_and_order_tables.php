<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Klienci (CRM) i zlecenia transportowe z uwagami szczególnymi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('vat_id', 32)->nullable()->unique();
            $table->string('country', 2)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('source', 48)->nullable(); // Trans.eu, Timocom, bezpośrednio...
            $table->unsignedSmallInteger('payment_days')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index('name');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 64);
            $table->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('client_name', 200); // nazwa z dokumentu, także gdy klient nie jest jeszcze w CRM
            $table->string('source', 48)->nullable();
            $table->string('status', 24)->default('planned')->index(); // planned|in_progress|delivered|invoiced|paid|cancelled
            $table->string('load_place', 255);
            $table->string('load_country', 2)->nullable();
            $table->date('load_date')->index();
            $table->time('load_from')->nullable();
            $table->time('load_to')->nullable();
            $table->string('unload_place', 255);
            $table->string('unload_country', 2)->nullable();
            $table->date('unload_date')->nullable();
            $table->time('unload_from')->nullable();
            $table->time('unload_to')->nullable();
            $table->string('cargo', 255)->nullable();
            $table->unsignedInteger('weight_kg')->nullable();
            $table->unsignedSmallInteger('pallets')->nullable();
            $table->unsignedInteger('distance_km')->nullable();
            $table->bigInteger('rate_minor')->nullable(); // kwota w groszach/centach waluty zlecenia
            $table->string('currency', 3)->default('PLN');
            $table->unsignedSmallInteger('payment_days')->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('imported_by_ai')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['client_name', 'number']);
        });

        Schema::create('order_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_important')->default(false)->index(); // UWAGI SZCZEGÓLNE: widoczne na pulpicie
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_notes');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('clients');
    }
};
