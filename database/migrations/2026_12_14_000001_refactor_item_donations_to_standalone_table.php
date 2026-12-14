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
        Schema::dropIfExists('item_donation_locations');
        Schema::dropIfExists('item_claims');
        Schema::dropIfExists('item_images');
        Schema::dropIfExists('item_donations');
        Schema::dropIfExists('campaign_item_requirements');
        Schema::dropIfExists('campaign_locations');
        Schema::dropIfExists('locations');

        Schema::create('item_donations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('item_category_id')->constrained('item_categories')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('condition', 30);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('unit', 30)->default('pcs');
            $table->string('status', 30)->default('available')->index();
            $table->string('pickup_province', 100)->nullable();
            $table->string('pickup_city', 100)->index();
            $table->string('pickup_district', 100)->index();
            $table->decimal('pickup_latitude', 8, 4)->nullable();
            $table->decimal('pickup_longitude', 9, 4)->nullable();
            $table->unsignedSmallInteger('pickup_radius_km')->default(3);
            $table->date('expired_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('item_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_donation_id')->constrained('item_donations')->cascadeOnDelete();
            $table->string('image_path');
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_images');
        Schema::dropIfExists('item_donations');
    }
};
