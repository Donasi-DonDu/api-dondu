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
        Schema::table('fundraiser_applications', function (Blueprint $table): void {
            $table->json('ocr_data')->nullable()->after('ktp_image_url');
            $table->decimal('ocr_confidence', 5, 4)->nullable()->after('ocr_data');
            $table->string('ocr_status', 30)->nullable()->after('ocr_confidence');
            $table->string('verification_stage', 40)->default('pending_review')->after('ocr_status');
            $table->string('selfie_image_path', 255)->nullable()->after('verification_stage');
            $table->string('face_status', 30)->nullable()->after('selfie_image_path');
            $table->decimal('face_match_score', 5, 4)->nullable()->after('face_status');
            $table->decimal('liveness_score', 5, 4)->nullable()->after('face_match_score');
            $table->timestamp('identity_confirmed_at')->nullable()->after('liveness_score');
            $table->timestamp('face_verified_at')->nullable()->after('identity_confirmed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fundraiser_applications', function (Blueprint $table): void {
            $table->dropColumn([
                'ocr_data', 'ocr_confidence', 'ocr_status', 'verification_stage',
                'selfie_image_path', 'face_status', 'face_match_score', 'liveness_score',
                'identity_confirmed_at', 'face_verified_at',
            ]);
        });
    }
};
