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
        if (! Schema::hasTable('usage_reports')) {
            Schema::create('usage_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->constrained('campaigns')->restrictOnDelete();
                $table->string('title', 200);
                $table->text('description');
                $table->decimal('amount_used', 15, 2);
                $table->string('receipt_image_url', 255);
                $table->timestamp('reported_at')->nullable();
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
        Schema::dropIfExists('usage_reports');
    }
};
