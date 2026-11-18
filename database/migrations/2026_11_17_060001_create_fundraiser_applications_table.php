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
        if (! Schema::hasTable('fundraiser_applications')) {
            Schema::create('fundraiser_applications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->string('ktp_number', 20);
                $table->string('ktp_image_url', 255);
                $table->string('bank_name', 100);
                $table->string('bank_account_number', 50);
                $table->string('bank_account_name', 150);
                $table->boolean('agreed_terms')->default(true);
                $table->enum('status', ['menunggu_verifikasi', 'approved', 'ditolak'])->default('menunggu_verifikasi');
                $table->text('admin_notes')->nullable();
                $table->timestamp('reviewed_at')->nullable();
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
        Schema::dropIfExists('fundraiser_applications');
    }
};
