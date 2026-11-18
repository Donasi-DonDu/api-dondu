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
        if (! Schema::hasTable('item_donations')) {
            Schema::create('item_donations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->restrictOnDelete();
                $table->foreignId('item_category_id')->constrained('item_categories')->restrictOnDelete();
                $table->string('item_name', 200);
                $table->unsignedInteger('total_quantity');
                $table->string('unit', 50);
                $table->string('condition', 100);
                $table->dateTime('expired_at')->nullable();
                $table->text('description')->nullable();
                $table->enum('status', ['pending', 'verified', 'completed', 'cancelled'])->default('pending');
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
        Schema::dropIfExists('item_donations');
    }
};
