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
        if (! Schema::hasTable('campaign_item_requirements')) {
            Schema::create('campaign_item_requirements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->constrained()->restrictOnDelete();
                $table->foreignId('item_category_id')->constrained('item_categories')->restrictOnDelete();
                $table->string('item_name');
                $table->text('specification');
                $table->json('accepted_conditions');
                $table->string('unit');
                $table->unsignedInteger('target_quantity');
                $table->unsignedInteger('collected_quantity')->default(0);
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
        Schema::dropIfExists('campaign_item_requirements');
    }
};
