<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropForeign(['campaign_id']);
            $table->foreignId('campaign_id')->nullable()->change();
            $table->foreignId('item_donation_id')->nullable()->after('campaign_id')->constrained('item_donations')->restrictOnDelete();
            $table->unique(['item_donation_id', 'donor_id']);
        });

        Schema::table('conversations', function (Blueprint $table): void {
            $table->foreign('campaign_id')->references('id')->on('campaigns')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropForeign(['campaign_id']);
            $table->dropUnique(['item_donation_id', 'donor_id']);
            $table->dropConstrainedForeignId('item_donation_id');
            $table->foreignId('campaign_id')->nullable(false)->change();
            $table->foreign('campaign_id')->references('id')->on('campaigns')->restrictOnDelete();
        });
    }
};
