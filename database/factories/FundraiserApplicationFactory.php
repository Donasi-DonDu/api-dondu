<?php

namespace Database\Factories;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FundraiserApplication>
 */
class FundraiserApplicationFactory extends Factory
{
    protected $model = FundraiserApplication::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nik = fake()->numerify('317#############');
        $fullName = fake('id_ID')->name();

        return [
            'user_id' => User::factory(),
            'full_name' => $fullName,
            'nik' => $nik,
            'ktp_image_path' => 'kyc/ktp/'.fake()->uuid().'.jpg',
            'selfie_image_path' => 'kyc/selfie/'.fake()->uuid().'.jpg',
            'extracted_nik' => $nik,
            'face_detected_in_ktp' => true,
            'face_detected_in_selfie' => true,
            'face_similarity_score' => 0.9125,
            'face_matched' => true,
            'kyc_notes' => 'Verifikasi wajah dan ekstraksi NIK cocok secara otomatis.',
            'ktp_number' => $nik,
            'ktp_image_url' => 'https://images.unsplash.com/photo-1586281380349-632531db7ed4?auto=format&fit=crop&w=800&q=80',
            'bank_name' => fake()->randomElement(['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI']),
            'bank_account_number' => fake()->numerify('############'),
            'bank_account_name' => $fullName,
            'agreed_terms' => true,
            'status' => FundraiserStatus::PENDING_VERIFICATION,
            'admin_notes' => null,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    /**
     * Indicate that the application is approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FundraiserStatus::APPROVED,
            'face_detected_in_ktp' => true,
            'face_detected_in_selfie' => true,
            'face_similarity_score' => 0.9350,
            'face_matched' => true,
            'kyc_notes' => 'Identitas KTP dan swafoto terverifikasi valid.',
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that the application is rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FundraiserStatus::REJECTED,
            'face_detected_in_ktp' => true,
            'face_detected_in_selfie' => true,
            'face_similarity_score' => 0.3420,
            'face_matched' => false,
            'kyc_notes' => 'Skor kemiripan wajah di bawah ambang batas.',
            'rejection_reason' => 'Wajah pada swafoto tidak cocok dengan foto pada KTP.',
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that the application needs revision.
     */
    public function revisionNeeded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FundraiserStatus::REVISION_NEEDED,
            'face_detected_in_ktp' => false,
            'face_detected_in_selfie' => true,
            'face_similarity_score' => 0.4510,
            'face_matched' => false,
            'kyc_notes' => 'Foto KTP buram sehingga wajah tidak terdeteksi.',
            'reviewed_at' => now(),
        ]);
    }
}
