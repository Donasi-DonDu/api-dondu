<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('item_categories')) {
            return;
        }

        if (Schema::hasColumn('item_categories', 'requires_medicine_type')) {
            Schema::table('item_categories', function (Blueprint $table): void {
                $table->dropColumn('requires_medicine_type');
            });
        }

        if (Schema::hasColumn('item_categories', 'slug')) {
            $medicineCategoryId = DB::table('item_categories')
                ->where('slug', 'obat-obatan-kesehatan')
                ->value('id');

            if ($medicineCategoryId !== null) {
                $inUse = Schema::hasTable('item_donations')
                    && DB::table('item_donations')->where('item_category_id', $medicineCategoryId)->exists();

                if (! $inUse) {
                    DB::table('item_categories')->where('id', $medicineCategoryId)->delete();
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('item_categories')) {
            return;
        }

        if (! Schema::hasColumn('item_categories', 'requires_medicine_type')) {
            Schema::table('item_categories', function (Blueprint $table): void {
                $table->boolean('requires_medicine_type')->default(false);
            });
        }
    }
};
