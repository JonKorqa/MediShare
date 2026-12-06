<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Moduli 2 – Rishpërndarja
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $t) {
            $t->id();
            $t->string('full_name');
            $t->string('phone')->nullable();
            $t->string('vehicle_plate', 20);
            $t->boolean('has_cold_box')->default(false);
            $t->timestamps();
        });

        Schema::create('shortage_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pharmacy_id')->constrained();
            $t->foreignId('medicine_id')->constrained();
            $t->unsignedInteger('requested_qty');
            $t->string('urgency', 10)->default('NORMAL');
            $t->date('needed_by')->nullable();
            $t->string('status', 20)->default('OPEN');
            $t->timestamps();
        });

        Schema::create('match_proposals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shortage_request_id')->constrained();
            $t->foreignId('stock_batch_id')->constrained();
            $t->decimal('score', 8, 2);
            $t->decimal('distance_km', 8, 2);
            $t->unsignedInteger('proposed_qty');
            $t->string('strategy_used', 30);
            $t->timestamps();
        });

        Schema::create('transfers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('match_proposal_id')->unique()->constrained();
            $t->foreignId('reservation_id')->constrained();
            $t->foreignId('courier_id')->nullable()->constrained();
            $t->unsignedInteger('quantity');
            $t->string('status', 20)->default('PLANNED');
            $t->dateTime('dispatched_at')->nullable();
            $t->dateTime('received_at')->nullable();
            $t->boolean('temperature_ok')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('match_proposals');
        Schema::dropIfExists('shortage_requests');
        Schema::dropIfExists('couriers');
    }
};
