<?php

namespace Database\Seeders;

use App\Models\CampaignCategory;
use Illuminate\Database\Seeder;

class CampaignCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Bencana Alam',
                'slug' => 'bencana-alam',
                'icon' => 'icons/bencana-alam.svg',
            ],
            [
                'name' => 'Kesehatan',
                'slug' => 'kesehatan',
                'icon' => 'icons/kesehatan.svg',
            ],
            [
                'name' => 'Pendidikan',
                'slug' => 'pendidikan',
                'icon' => 'icons/pendidikan.svg',
            ],
            [
                'name' => 'Panti Asuhan',
                'slug' => 'panti-asuhan',
                'icon' => 'icons/panti-asuhan.svg',
            ],
            [
                'name' => 'Kemanusiaan',
                'slug' => 'kemanusiaan',
                'icon' => 'icons/kemanusiaan.svg',
            ],
            [
                'name' => 'Lingkungan',
                'slug' => 'lingkungan',
                'icon' => 'icons/lingkungan.svg',
            ],
        ];

        foreach ($categories as $category) {
            CampaignCategory::firstOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
