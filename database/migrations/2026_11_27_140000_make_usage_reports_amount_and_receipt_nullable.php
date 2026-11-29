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
        if (Schema::hasTable('usage_reports')) {
            Schema::table('usage_reports', function (Blueprint $table): void {
                if (Schema::hasColumn('usage_reports', 'amount_used')) {
                    $table->decimal('amount_used', 15, 2)->nullable()->change();
                }

                if (Schema::hasColumn('usage_reports', 'receipt_image_url')) {
                    $table->string('receipt_image_url', 255)->nullable()->change();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('usage_reports')) {
            Schema::table('usage_reports', function (Blueprint $table): void {
                if (Schema::hasColumn('usage_reports', 'amount_used')) {
                    $table->decimal('amount_used', 15, 2)->nullable(false)->change();
                }

                if (Schema::hasColumn('usage_reports', 'receipt_image_url')) {
                    $table->string('receipt_image_url', 255)->nullable(false)->change();
                }
            });
        }
    }
};
