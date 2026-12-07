<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    /** @var list<array{name: string, address: string, city: string, lat: float, lng: float}> */
    private const LOCATIONS = [
        [
            'name' => 'Posko Utama Jakarta Pusat',
            'address' => 'Jl. Salemba Raya No. 45, Senen, Jakarta Pusat',
            'city' => 'Jakarta Pusat',
            'lat' => -6.1914,
            'lng' => 106.8489,
        ],
        [
            'name' => 'Posko Relawan Bandung',
            'address' => 'Jl. Diponegoro No. 22, Citarum, Bandung Wetan, Kota Bandung',
            'city' => 'Bandung',
            'lat' => -6.9025,
            'lng' => 107.6188,
        ],
        [
            'name' => 'Gudang Logistik Surabaya',
            'address' => 'Jl. Ahmad Yani No. 118, Gayungan, Kota Surabaya',
            'city' => 'Surabaya',
            'lat' => -7.3292,
            'lng' => 112.7311,
        ],
        [
            'name' => 'Posko Peduli Yogyakarta',
            'address' => 'Jl. Kaliurang KM 5,5, Depok, Kabupaten Sleman',
            'city' => 'Yogyakarta',
            'lat' => -7.7568,
            'lng' => 110.3785,
        ],
        [
            'name' => 'Posko Kemanusiaan Semarang',
            'address' => 'Jl. Pandanaran No. 82, Mugassari, Semarang Selatan, Kota Semarang',
            'city' => 'Semarang',
            'lat' => -6.9879,
            'lng' => 110.4146,
        ],
        [
            'name' => 'Posko Bantuan Medan',
            'address' => 'Jl. Gatot Subroto No. 140, Medan Petisah, Kota Medan',
            'city' => 'Medan',
            'lat' => 3.5912,
            'lng' => 98.6579,
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $location = fake()->randomElement(self::LOCATIONS);

        return [
            'campaign_id' => null,
            'name' => $location['name'],
            'address' => $location['address'],
            'city' => $location['city'],
            'latitude' => $location['lat'],
            'longitude' => $location['lng'],
            'pic_name' => fake('id_ID')->name(),
            'pic_phone' => '08'.fake()->numerify('##########'),
            'operational_hours' => 'Senin - Minggu, 08:00 - 17:00 WIB',
            'is_active' => true,
        ];
    }
}
