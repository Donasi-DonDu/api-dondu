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
            return;
        }

        Schema::table('fundraiser_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('fundraiser_applications', 'full_name')) {
                $table->string('full_name')->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'nik')) {
                $table->string('nik', 16)->nullable()->after('full_name');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'ktp_image_path')) {
                $table->string('ktp_image_path')->nullable()->after('nik');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'selfie_image_path')) {
                $table->string('selfie_image_path')->nullable()->after('ktp_image_path');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'extracted_nik')) {
                $table->string('extracted_nik', 16)->nullable()->after('selfie_image_path');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'face_detected_in_ktp')) {
                $table->boolean('face_detected_in_ktp')->default(false)->after('extracted_nik');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'face_detected_in_selfie')) {
                $table->boolean('face_detected_in_selfie')->default(false)->after('face_detected_in_ktp');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'face_similarity_score')) {
                $table->decimal('face_similarity_score', 5, 4)->nullable()->after('face_detected_in_selfie');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'face_matched')) {
                $table->boolean('face_matched')->default(false)->after('face_similarity_score');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'kyc_notes')) {
                $table->text('kyc_notes')->nullable()->after('face_matched');
            }
            if (! Schema::hasColumn('fundraiser_applications', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->restrictOnDelete();
            }
            if (! Schema::hasColumn('fundraiser_applications', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('reviewed_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep historical columns because this migration is part of the migration chain.
    }
};
