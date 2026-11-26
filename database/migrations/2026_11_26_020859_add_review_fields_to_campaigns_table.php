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
        if (Schema::hasTable('campaigns') && ! Schema::hasColumn('campaigns', 'admin_notes')) {
            Schema::table('campaigns', function (Blueprint $table): void {
                $table->text('admin_notes')->nullable()->after('status');
                $table->timestamp('reviewed_at')->nullable()->after('admin_notes');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('campaigns') && Schema::hasColumn('campaigns', 'admin_notes')) {
            Schema::table('campaigns', function (Blueprint $table): void {
                $table->dropColumn(['admin_notes', 'reviewed_at']);
            });
        }
    }
};
