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
        if (Schema::hasTable('item_donation_locations') && ! Schema::hasColumn('item_donation_locations', 'received_by')) {
            Schema::table('item_donation_locations', function (Blueprint $table): void {
                $table->foreignId('received_by')
                    ->nullable()
                    ->after('received_at')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('item_donation_locations') && Schema::hasColumn('item_donation_locations', 'received_by')) {
            Schema::table('item_donation_locations', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('received_by');
            });
        }
    }
};
