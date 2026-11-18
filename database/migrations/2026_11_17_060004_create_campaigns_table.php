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
        if (! Schema::hasTable('campaigns')) {
            Schema::create('campaigns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('category_id')->constrained('campaign_categories')->restrictOnDelete();
                $table->string('title', 200);
                $table->string('slug', 220)->unique();
                $table->text('description');
                $table->string('poster_url', 255)->nullable();
                $table->text('purpose');
                $table->string('beneficiaries', 255);
                $table->text('fund_usage_plan');
                $table->enum('donation_type', ['uang', 'barang', 'keduanya'])->default('keduanya');
                $table->decimal('target_amount', 15, 2)->default(0);
                $table->decimal('collected_amount', 15, 2)->default(0);
                $table->date('start_date');
                $table->date('end_date');
                $table->enum('status', ['draft', 'menunggu_verifikasi', 'aktif', 'selesai', 'ditolak'])->default('draft');
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
