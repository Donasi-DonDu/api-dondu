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
        if (Schema::hasTable('campaigns')) {
            Schema::table('campaigns', function (Blueprint $table): void {
                $table->text('purpose')->nullable()->change();
                $table->string('beneficiaries', 255)->nullable()->change();
                $table->text('fund_usage_plan')->nullable()->change();
            });
        }

        if (Schema::hasTable('item_donations')) {
            Schema::table('item_donations', function (Blueprint $table): void {
                $table->foreignId('item_category_id')->nullable()->change();
                $table->string('condition', 255)->change();

                if (! Schema::hasColumn('item_donations', 'specifications')) {
                    $table->text('specifications')->nullable()->after('unit');
                }

                if (! Schema::hasColumn('item_donations', 'rejected_condition')) {
                    $table->text('rejected_condition')->nullable()->after('condition');
                }
            });
        }

        if (Schema::hasTable('locations')) {
            Schema::table('locations', function (Blueprint $table): void {
                $table->string('city', 100)->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('item_donations')) {
            $columnsToDrop = array_values(array_filter([
                Schema::hasColumn('item_donations', 'specifications') ? 'specifications' : null,
                Schema::hasColumn('item_donations', 'rejected_condition') ? 'rejected_condition' : null,
            ]));

            if ($columnsToDrop !== []) {
                Schema::table('item_donations', function (Blueprint $table) use ($columnsToDrop): void {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }
};
