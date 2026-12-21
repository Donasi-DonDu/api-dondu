<?php

namespace Database\Seeders;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use Database\Seeders\Concerns\SeedImageHelper;
use Illuminate\Database\Seeder;

class FundraiserApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@dondu.id')->firstOrFail();
        $budi = User::where('email', 'budi.verified@dondu.id')->firstOrFail();
        $siti = User::where('email', 'siti.verified@dondu.id')->firstOrFail();
        $dewi = User::where('email', 'dewi.pending@dondu.id')->firstOrFail();
        $agus = User::where('email', 'agus.revision@dondu.id')->firstOrFail();

        $budiKtpPath = SeedImageHelper::ensureImage('fundraiser/ktp/seed/ktp-budi.jpg', 'KTP Budi Santoso', 'NIK: 3578011505900001', '#1E3A8A', 800, 500, 'local');
        $sitiKtpPath = SeedImageHelper::ensureImage('fundraiser/ktp/seed/ktp-siti.jpg', 'KTP Siti Aminah', 'NIK: 3573024808920002', '#065F46', 800, 500, 'local');
        $dewiKtpPath = SeedImageHelper::ensureImage('fundraiser/ktp/seed/ktp-dewi.jpg', 'KTP Dewi Lestari', 'NIK: 3578045203950003', '#B45309', 800, 500, 'local');
        $agusKtpPath = SeedImageHelper::ensureImage('fundraiser/ktp/seed/ktp-agus.jpg', 'KTP Agus Setiawan', 'Blur / Perlu Foto Ulang', '#9F1239', 800, 500, 'local');

        $applications = [
            [
                'user_id' => $budi->id,
                'application_number' => 'FA-20261101-0001',
                'full_name' => 'Budi Santoso',
                'nik' => '3578011505900001',
                'ktp_number' => '3578011505900001',
                'extracted_nik' => '3578011505900001',
                'birth_place' => 'Surabaya',
                'birth_date' => '1990-05-15',
                'phone' => $budi->phone,
                'ktp_address' => 'Jl. Dharmawangsa No. 25, Gubeng, Surabaya',
                'gender' => 'Laki-laki',
                'ktp_image_path' => $budiKtpPath,
                'ktp_image_url' => $budiKtpPath,
                'selfie_image_path' => SeedImageHelper::ensureImage('fundraiser/selfie/seed/selfie-budi.jpg', 'Selfie KYC Budi', 'Face Match: 94.5%', '#1E40AF', 600, 800, 'local'),
                'face_detected_in_ktp' => true,
                'face_detected_in_selfie' => true,
                'face_similarity_score' => 0.9450,
                'face_matched' => true,
                'kyc_notes' => 'Verifikasi KTP dan wajah berhasil otomatis.',
                'bank_name' => 'BCA',
                'bank_account_number' => '8290112233',
                'bank_account_name' => 'Budi Santoso',
                'bank_account_holder' => 'Budi Santoso',
                'agreed_terms' => true,
                'email_verified_at' => now()->subDays(20),
                'submitted_at' => now()->subDays(20),
                'status' => FundraiserStatus::APPROVED,
                'admin_notes' => 'Dokumen KTP, selfie, dan rekening bank valid.',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now()->subDays(19),
            ],
            [
                'user_id' => $siti->id,
                'application_number' => 'FA-20261102-0002',
                'full_name' => 'Siti Aminah',
                'nik' => '3573024808920002',
                'ktp_number' => '3573024808920002',
                'extracted_nik' => '3573024808920002',
                'birth_place' => 'Malang',
                'birth_date' => '1992-08-08',
                'phone' => $siti->phone,
                'ktp_address' => 'Jl. Soekarno Hatta No. 18, Lowokwaru, Malang',
                'gender' => 'Perempuan',
                'ktp_image_path' => $sitiKtpPath,
                'ktp_image_url' => $sitiKtpPath,
                'selfie_image_path' => SeedImageHelper::ensureImage('fundraiser/selfie/seed/selfie-siti.jpg', 'Selfie KYC Siti', 'Face Match: 92.1%', '#047857', 600, 800, 'local'),
                'face_detected_in_ktp' => true,
                'face_detected_in_selfie' => true,
                'face_similarity_score' => 0.9210,
                'face_matched' => true,
                'kyc_notes' => 'Verifikasi KTP dan wajah berhasil otomatis.',
                'bank_name' => 'Mandiri',
                'bank_account_number' => '1440012345678',
                'bank_account_name' => 'Siti Aminah',
                'bank_account_holder' => 'Siti Aminah',
                'agreed_terms' => true,
                'email_verified_at' => now()->subDays(18),
                'submitted_at' => now()->subDays(18),
                'status' => FundraiserStatus::APPROVED,
                'admin_notes' => 'Terverifikasi lengkap.',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now()->subDays(17),
            ],
            [
                'user_id' => $dewi->id,
                'application_number' => 'FA-20261210-0003',
                'full_name' => 'Dewi Lestari',
                'nik' => '3578045203950003',
                'ktp_number' => '3578045203950003',
                'extracted_nik' => '3578045203950003',
                'birth_place' => 'Surabaya',
                'birth_date' => '1995-03-12',
                'phone' => $dewi->phone,
                'ktp_address' => 'Jl. Diponegoro No. 40, Wonokromo, Surabaya',
                'gender' => 'Perempuan',
                'ktp_image_path' => $dewiKtpPath,
                'ktp_image_url' => $dewiKtpPath,
                'selfie_image_path' => SeedImageHelper::ensureImage('fundraiser/selfie/seed/selfie-dewi.jpg', 'Selfie KYC Dewi', 'Face Match: 89.3%', '#D97706', 600, 800, 'local'),
                'face_detected_in_ktp' => true,
                'face_detected_in_selfie' => true,
                'face_similarity_score' => 0.8930,
                'face_matched' => true,
                'kyc_notes' => 'Menunggu tinjauan akhir dari admin.',
                'bank_name' => 'BRI',
                'bank_account_number' => '009801002345501',
                'bank_account_name' => 'Dewi Lestari',
                'bank_account_holder' => 'Dewi Lestari',
                'agreed_terms' => true,
                'email_verified_at' => now()->subDays(2),
                'submitted_at' => now()->subDays(2),
                'status' => FundraiserStatus::PENDING_VERIFICATION,
                'admin_notes' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ],
            [
                'user_id' => $agus->id,
                'application_number' => 'FA-20261208-0004',
                'full_name' => 'Agus Setiawan',
                'nik' => '3576011010880004',
                'ktp_number' => '3576011010880004',
                'extracted_nik' => '3576011010880004',
                'birth_place' => 'Mojokerto',
                'birth_date' => '1988-10-10',
                'phone' => $agus->phone,
                'ktp_address' => 'Jl. Pahlawan No. 88, Magersari, Mojokerto',
                'gender' => 'Laki-laki',
                'ktp_image_path' => $agusKtpPath,
                'ktp_image_url' => $agusKtpPath,
                'selfie_image_path' => SeedImageHelper::ensureImage('fundraiser/selfie/seed/selfie-agus.jpg', 'Selfie KYC Agus', 'Face Match: 61.2%', '#BE123C', 600, 800, 'local'),
                'face_detected_in_ktp' => true,
                'face_detected_in_selfie' => true,
                'face_similarity_score' => 0.6120,
                'face_matched' => false,
                'kyc_notes' => 'Skor kemiripan wajah rendah karena pencahayaan redup.',
                'bank_name' => 'BNI',
                'bank_account_number' => '0456789123',
                'bank_account_name' => 'Agus Setiawan',
                'bank_account_holder' => 'Agus Setiawan',
                'agreed_terms' => true,
                'email_verified_at' => now()->subDays(5),
                'submitted_at' => now()->subDays(5),
                'status' => FundraiserStatus::REVISION_NEEDED,
                'admin_notes' => 'Foto selfie kurang jelas, silakan unggah ulang foto selfie memegang KTP di tempat terang.',
                'rejection_reason' => 'Pencahayaan foto selfie kurang jelas.',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now()->subDays(4),
            ],
        ];

        foreach ($applications as $appData) {
            FundraiserApplication::updateOrCreate(
                ['application_number' => $appData['application_number']],
                $appData
            );
        }
    }
}
