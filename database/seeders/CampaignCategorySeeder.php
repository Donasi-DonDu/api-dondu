<?php

namespace Database\Seeders;

use App\Models\CampaignCategory;
use Illuminate\Database\Seeder;

class CampaignCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Bencana Alam', 'slug' => 'bencana-alam', 'icon' => 'alert-triangle'],
            ['name' => 'Pendidikan', 'slug' => 'pendidikan', 'icon' => 'book-open'],
            ['name' => 'Kesehatan', 'slug' => 'kesehatan', 'icon' => 'heart-pulse'],
            ['name' => 'Kemanusiaan', 'slug' => 'kemanusiaan', 'icon' => 'hands-helping'],
            ['name' => 'Lingkungan', 'slug' => 'lingkungan', 'icon' => 'leaf'],
        ];

        foreach ($categories as $category) {
            CampaignCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
