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
        if (! Schema::hasTable('item_claims')) {
            Schema::create('item_claims', function (Blueprint $table) {
                $table->id();
                $table->foreignId('item_donation_id')->constrained('item_donations')->restrictOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
                $table->unsignedInteger('quantity_claimed');
                $table->dateTime('claim_date');
                $table->enum('status', ['pending', 'approved', 'picked_up', 'rejected'])->default('pending');
                $table->text('notes')->nullable();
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
        Schema::dropIfExists('item_claims');
    }
};
