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
        if (! Schema::hasTable('item_categories')) {
            return;
        }

        Schema::table('item_categories', function (Blueprint $table): void {
            if (! Schema::hasColumn('item_categories', 'parent_id')) {
                $table->foreignId('parent_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('item_categories')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('item_categories', 'sort_order')) {
                $table->unsignedSmallInteger('sort_order')
                    ->default(0)
                    ->after('icon')
                    ->index();
            }

            if (! Schema::hasColumn('item_categories', 'is_active')) {
                $table->boolean('is_active')
                    ->default(true)
                    ->after('sort_order')
                    ->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('item_categories')) {
            return;
        }

        Schema::table('item_categories', function (Blueprint $table): void {
            if (Schema::hasColumn('item_categories', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
            }

            $columnsToDrop = array_values(array_filter([
                Schema::hasColumn('item_categories', 'sort_order') ? 'sort_order' : null,
                Schema::hasColumn('item_categories', 'is_active') ? 'is_active' : null,
            ]));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
