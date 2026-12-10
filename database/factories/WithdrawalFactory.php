<?php

namespace Database\Factories;

use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Withdrawal>
 */
class WithdrawalFactory extends Factory
{
    protected $model = Withdrawal::class;

    /** @var list<string> */
    private const PURPOSE_NOTES = [
        'Pembelian paket sembako dan kebutuhan pokok untuk warga terdampak.',
        'Pembayaran biaya operasional posko dan distribusi logistik lapangan.',
        'Pengadaan buku pelajaran, seragam, dan perlengkapan sekolah siswa.',
        'Pembelian obat-obatan esensial dan alat kesehatan klinik keliling.',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'user_id' => User::factory(),
            'amount' => fake()->randomElement([500000, 1000000, 2000000, 3500000, 5000000]),
            'bank_name' => fake()->randomElement(['BCA', 'BNI', 'BRI', 'Mandiri', 'BSI']),
            'bank_account_number' => fake()->numerify('############'),
            'bank_account_name' => fake('id_ID')->name(),
            'purpose_note' => fake()->randomElement(self::PURPOSE_NOTES),
            'proof_transfer_url' => null,
            'status' => WithdrawalStatus::Pending,
            'admin_notes' => null,
            'processed_at' => null,
            'reviewed_at' => null,
            'transfer_reference' => null,
        ];
    }

    public function disbursed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WithdrawalStatus::Disbursed,
            'processed_at' => now(),
            'reviewed_at' => now()->subHours(2),
            'proof_transfer_url' => 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=800&q=80',
            'transfer_reference' => 'TRF-'.fake()->unique()->numerify('######'),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WithdrawalStatus::Rejected,
            'reviewed_at' => now(),
            'admin_notes' => 'Mohon lampirkan rincian rencana penggunaan dana yang lebih jelas.',
        ]);
    }
}
