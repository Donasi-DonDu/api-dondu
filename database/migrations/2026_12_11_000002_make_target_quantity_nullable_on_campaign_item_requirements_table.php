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
            return;
        }

        Schema::table('campaign_item_requirements', function (Blueprint $table): void {
            $table->unsignedInteger('target_quantity')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('campaign_item_requirements')) {
            return;
        }

        Schema::table('campaign_item_requirements', function (Blueprint $table): void {
            $table->unsignedInteger('target_quantity')->nullable(false)->change();
        });
    }
};
