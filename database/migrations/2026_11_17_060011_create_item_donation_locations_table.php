<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('item_donation_locations')) {
            Schema::create('item_donation_locations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('item_donation_id')->constrained('item_donations')->restrictOnDelete();
                $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
                $table->unsignedInteger('allocated_quantity');
                $table->dateTime('dropoff_schedule')->nullable();
                $table->enum('status', ['pending', 'received', 'cancelled'])->default('pending');
                $table->timestamp('received_at')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_donation_locations');
    }
};
