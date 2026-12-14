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
        Schema::table('item_donations', function (Blueprint $table): void {
            $table->unsignedBigInteger('item_category_id')->nullable()->change();
            $table->string('condition', 30)->nullable()->change();
            $table->string('status', 30)->default('pending_moderation')->change();
            $table->string('pickup_city', 100)->nullable()->change();
            $table->string('pickup_district', 100)->nullable()->change();

            $table->string('availability_type', 30)->default('in_stock')->after('unit');
            $table->json('tags')->nullable()->after('description');
            $table->string('sku', 100)->nullable()->after('tags');
            $table->json('meetup_preferences')->nullable()->after('pickup_radius_km');
            $table->text('rejection_reason')->nullable()->after('metadata');
            $table->foreignId('reviewed_by')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_donations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn([
                'availability_type',
                'tags',
                'sku',
                'meetup_preferences',
                'rejection_reason',
                'reviewed_at',
            ]);

            $table->unsignedBigInteger('item_category_id')->nullable(false)->change();
            $table->string('condition', 30)->nullable(false)->change();
            $table->string('status', 30)->default('available')->change();
            $table->string('pickup_city', 100)->nullable(false)->change();
            $table->string('pickup_district', 100)->nullable(false)->change();
        });
    }
};
