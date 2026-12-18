<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookmarks', function (Blueprint $table): void {
            $table->foreignId('campaign_id')->nullable()->change();
            $table->foreignId('item_donation_id')->nullable()->after('campaign_id')->constrained('item_donations')->restrictOnDelete();
            $table->unique(['user_id', 'item_donation_id'], 'bookmarks_user_item_donation_unique');
        });
    }

    public function down(): void
    {
        DB::table('bookmarks')->whereNotNull('item_donation_id')->delete();

        Schema::table('bookmarks', function (Blueprint $table): void {
            $table->dropUnique('bookmarks_user_item_donation_unique');
            $table->dropConstrainedForeignId('item_donation_id');
            $table->foreignId('campaign_id')->nullable(false)->change();
        });
    }
};
