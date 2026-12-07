<?php

namespace Database\Factories;

use App\Models\CatalogComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogComment>
 */
class CatalogCommentFactory extends Factory
{
    /** @var list<string> */
    private const COMMENTS = [
        'Apakah posko juga menerima bantuan pakaian bayi dan popok?',
        'Untuk pengiriman barang via ekspedisi, apakah bisa ditujukan langsung ke posko utama?',
        'Semoga bantuan yang terkumpul bisa segera meringankan beban warga terdampak.',
        'Apakah laporan penyaluran akan diunggah secara berkala di halaman ini?',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'comment_text' => fake()->randomElement(self::COMMENTS),
        ];
    }
}
