<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Moduli 1 – Inventari
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('license_no')->unique();
            $t->string('address');
            $t->decimal('latitude', 9, 6);
            $t->decimal('longitude', 9, 6);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('medicines', function (Blueprint $t) {
            $t->id();
            $t->string('atc_code', 10)->unique();
            $t->string('name');
            $t->string('form');
            $t->string('strength');
            $t->boolean('requires_cold_chain')->default(false);
            $t->boolean('is_controlled')->default(false);
            $t->timestamps();
        });

        Schema::create('stock_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pharmacy_id')->constrained();
            $t->foreignId('medicine_id')->constrained();
            $t->string('lot_number', 40);
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('reserved_qty')->default(0);
            $t->date('expiry_date');
            $t->string('status', 20)->default('AVAILABLE');
            $t->timestamps();
            $t->index(['medicine_id', 'expiry_date']);
        });

        Schema::create('surplus_offers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_batch_id')->unique()->constrained();
            $t->unsignedInteger('offered_qty');
            $t->dateTime('offered_at');
            $t->date('valid_until');
            $t->string('status', 20)->default('OPEN');
            $t->timestamps();
        });

        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_batch_id')->constrained();
            $t->unsignedInteger('quantity');
            $t->string('status', 20)->default('ACTIVE');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('surplus_offers');
        Schema::dropIfExists('stock_batches');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('pharmacies');
    }
};
