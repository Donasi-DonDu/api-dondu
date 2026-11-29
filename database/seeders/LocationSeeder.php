<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            [
                'name' => 'Posko Bencana Jakarta',
                'address' => 'Jl. Posko Bencana No. 1, Jakarta Pusat',
                'city' => 'Jakarta',
                'latitude' => -6.1751,
                'longitude' => 106.8650,
                'pic_name' => 'Budi Santoso',
                'pic_phone' => '081234567890',
                'operational_hours' => 'Senin - Minggu, 08:00 - 17:00 WIB',
                'is_active' => true,
            ],
            [
                'name' => 'Posko Bencana Bandung',
                'address' => 'Jl. Posko Bencana No. 2, Bandung',
                'city' => 'Bandung',
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'pic_name' => 'Siti Aminah',
                'pic_phone' => '081234567891',
                'operational_hours' => 'Senin - Minggu, 08:00 - 17:00 WIB',
                'is_active' => true,
            ],
            [
                'name' => 'Posko Bencana Surabaya',
                'address' => 'Jl. Posko Bencana No. 3, Surabaya',
                'city' => 'Surabaya',
                'latitude' => -7.2575,
                'longitude' => 112.7521,
                'pic_name' => 'Andi Wijaya',
                'pic_phone' => '081234567892',
                'operational_hours' => 'Senin - Minggu, 08:00 - 17:00 WIB',
                'is_active' => true,
            ],
        ];

        foreach ($locations as $location) {
            Location::firstOrCreate(
                ['name' => $location['name']],
                $location
            );
        }
    }
}
