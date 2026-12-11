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
            if (! Schema::hasColumn('item_categories', 'slug')) {
                $table->string('slug')->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('item_categories', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }
            if (! Schema::hasColumn('item_categories', 'examples')) {
                $table->text('examples')->nullable()->after('description');
            }
            if (! Schema::hasColumn('item_categories', 'default_unit')) {
                $table->string('default_unit')->default('pcs')->after('examples');
            }
            if (! Schema::hasColumn('item_categories', 'min_quantity')) {
                $table->unsignedInteger('min_quantity')->default(1)->after('default_unit');
            }
            if (! Schema::hasColumn('item_categories', 'guidelines')) {
                $table->json('guidelines')->nullable()->after('min_quantity');
            }
            if (! Schema::hasColumn('item_categories', 'allowed_conditions')) {
                $table->json('allowed_conditions')->nullable()->after('guidelines');
            }
            if (! Schema::hasColumn('item_categories', 'requires_expiry')) {
                $table->boolean('requires_expiry')->default(false)->after('allowed_conditions');
            }
            if (! Schema::hasColumn('item_categories', 'min_expiry_days')) {
                $table->unsignedSmallInteger('min_expiry_days')->default(0)->after('requires_expiry');
            }
            if (! Schema::hasColumn('item_categories', 'requires_medicine_type')) {
                $table->boolean('requires_medicine_type')->default(false)->after('min_expiry_days');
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
            if (Schema::hasColumn('item_categories', 'slug')) {
                $table->dropUnique(['slug']);
            }

            $columnsToDrop = array_values(array_filter([
                Schema::hasColumn('item_categories', 'slug') ? 'slug' : null,
                Schema::hasColumn('item_categories', 'description') ? 'description' : null,
                Schema::hasColumn('item_categories', 'examples') ? 'examples' : null,
                Schema::hasColumn('item_categories', 'default_unit') ? 'default_unit' : null,
                Schema::hasColumn('item_categories', 'min_quantity') ? 'min_quantity' : null,
                Schema::hasColumn('item_categories', 'guidelines') ? 'guidelines' : null,
                Schema::hasColumn('item_categories', 'allowed_conditions') ? 'allowed_conditions' : null,
                Schema::hasColumn('item_categories', 'requires_expiry') ? 'requires_expiry' : null,
                Schema::hasColumn('item_categories', 'min_expiry_days') ? 'min_expiry_days' : null,
                Schema::hasColumn('item_categories', 'requires_medicine_type') ? 'requires_medicine_type' : null,
            ]));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
