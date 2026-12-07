<?php

namespace Database\Factories;

use App\Models\CampaignCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CampaignCategory>
 */
class CampaignCategoryFactory extends Factory
{
    protected $model = CampaignCategory::class;

    /** @var list<string> */
    private const CATEGORIES = [
        'Bencana Alam',
        'Pendidikan',
        'Kesehatan & Medis',
        'Panti Asuhan & Sosial',
        'Lingkungan Hidup',
        'Infrastruktur & Ibadah',
        'Kemanusiaan',
        'Pemberdayaan Ekonomi',
    ];

    private static int $sequence = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $index = self::$sequence++;
        $base = self::CATEGORIES[$index % count(self::CATEGORIES)];
        $cycle = intdiv($index, count(self::CATEGORIES));
        $name = $cycle === 0 ? $base : "{$base} {$cycle}";

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'icon' => null,
        ];
    }
}
