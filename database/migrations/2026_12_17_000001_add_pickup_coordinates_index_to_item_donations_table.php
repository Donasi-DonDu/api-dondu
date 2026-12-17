<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_donations', function (Blueprint $table): void {
            $table->index(['pickup_latitude', 'pickup_longitude'], 'item_donations_pickup_coords_index');
        });
    }

    public function down(): void
    {
        Schema::table('item_donations', function (Blueprint $table): void {
            $table->dropIndex('item_donations_pickup_coords_index');
        });
    }
};
