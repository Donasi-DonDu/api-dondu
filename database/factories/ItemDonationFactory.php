<?php

namespace Database\Factories;

use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Models\Campaign;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemDonation>
 */
class ItemDonationFactory extends Factory
{
    protected $model = ItemDonation::class;

    /** @var list<array{item_name: string, unit: string, specifications: string, condition: ItemCondition, description: string}> */
    private const ITEMS = [
        [
            'item_name' => 'Beras Medium Kemasan 5 kg',
            'unit' => 'kg',
            'specifications' => 'Beras putih bersih kemasan karung 5 kg, produksi baru.',
            'condition' => ItemCondition::Sealed,
            'description' => 'Donasi beras untuk kebutuhan dapur umum dan paket sembako warga.',
        ],
        [
            'item_name' => 'Selimut Tebal Dewasa & Anak',
            'unit' => 'pcs',
            'specifications' => 'Bahan fleece lembut ukuran 150x200 cm, sudah dicuci bersih.',
            'condition' => ItemCondition::GoodUsed,
            'description' => 'Selimut layak pakai dalam kondisi bersih dan terlipat rapi.',
        ],
        [
            'item_name' => 'Paket Alat Tulis & Buku Sekolah',
            'unit' => 'paket',
            'specifications' => 'Berisi 10 buku tulis, pulpen, pensil, penghapus, dan penggaris.',
            'condition' => ItemCondition::New,
            'description' => 'Perlengkapan belajar baru untuk anak-anak panti asuhan dan SD.',
        ],
        [
            'item_name' => 'Air Mineral Botol 600 ml',
            'unit' => 'dus',
            'specifications' => '1 dus isi 24 botol kemasan 600 ml tersegel.',
            'condition' => ItemCondition::Sealed,
            'description' => 'Persediaan air minum bersih untuk posko pengungsian.',
        ],
        [
            'item_name' => 'Pakaian Anak & Dewasa Layak Pakai',
            'unit' => 'pcs',
            'specifications' => 'Kaos, kemeja, dan celana bersih, tidak sobek, sudah disortir.',
            'condition' => ItemCondition::GoodUsed,
            'description' => 'Pakaian layak pakai siap distribusi untuk korban terdampak.',
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $item = fake()->randomElement(self::ITEMS);

        return [
            'user_id' => User::factory(),
            'campaign_id' => Campaign::factory(),
            'item_category_id' => ItemCategory::factory(),
            'requirement_id' => null,
            'item_name' => $item['item_name'],
            'total_quantity' => fake()->numberBetween(5, 50),
            'unit' => $item['unit'],
            'specifications' => $item['specifications'],
            'condition' => $item['condition']->value,
            'rejected_condition' => 'Rusak, kadaluarsa, atau tidak layak pakai',
            'expired_at' => fake()->optional()->dateTimeBetween('+3 months', '+1 year'),
            'description' => $item['description'],
            'status' => ItemDonationStatus::SCHEDULED,
        ];
    }
}
