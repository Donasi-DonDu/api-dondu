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
            ['name' => 'Kesehatan', 'slug' => 'kesehatan', 'icon' => 'heart-pulse'],
            ['name' => 'Pendidikan', 'slug' => 'pendidikan', 'icon' => 'book-open'],
            ['name' => 'Kemanusiaan dan Sosial', 'slug' => 'kemanusiaan', 'icon' => 'hands-helping'],
            ['name' => 'Keagamaan', 'slug' => 'keagamaan', 'icon' => 'landmark'],
            ['name' => 'Hewan', 'slug' => 'hewan', 'icon' => 'paw-print'],
            ['name' => 'Lingkungan', 'slug' => 'lingkungan', 'icon' => 'leaf'],
            ['name' => 'Kegiatan Sosial', 'slug' => 'kegiatan-sosial', 'icon' => 'users'],
        ];

        foreach ($categories as $category) {
            CampaignCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
