<?php

namespace Database\Seeders;

use App\Enums\ItemAvailabilityType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\User;
use Illuminate\Database\Seeder;

class ItemDonationSeeder extends Seeder
{
    public function run(): void
    {
        $budi = User::where('email', 'budi.verified@dondu.id')->firstOrFail();
        $siti = User::where('email', 'siti.verified@dondu.id')->firstOrFail();

        $categories = ItemCategory::all()->keyBy('slug');

        $items = [
            [
                'user_id' => $budi->id,
                'item_category_id' => $categories['makanan-instan']->id,
                'title' => 'Paket Mie Instan & Beras 5kg Tersegel',
                'description' => '3 kardus mie instan dan beras kemasan 5kg masih tersegel pabrik.',
                'condition' => ItemCondition::Sealed,
                'quantity' => 3,
                'unit' => 'kardus',
                'availability_type' => ItemAvailabilityType::InStock,
                'status' => ItemDonationStatus::Available,
                'pickup_province' => 'Jawa Timur',
                'pickup_city' => 'Surabaya',
                'pickup_district' => 'Gubeng',
                'pickup_latitude' => -7.27,
                'pickup_longitude' => 112.75,
                'pickup_radius_km' => 3,
                'expired_at' => now()->addDays(90)->toDateString(),
            ],
            [
                'user_id' => $budi->id,
                'item_category_id' => $categories['pakaian']->id,
                'title' => 'Jaket & Kaos Dewasa Layak Pakai',
                'description' => '10 pcs pakaian dewasa bersih sudah dicuci dan dilipat rapi.',
                'condition' => ItemCondition::GoodUsed,
                'quantity' => 10,
                'unit' => 'pcs',
                'availability_type' => ItemAvailabilityType::InStock,
                'status' => ItemDonationStatus::Available,
                'pickup_province' => 'Jawa Timur',
                'pickup_city' => 'Sidoarjo',
                'pickup_district' => 'Waru',
                'pickup_latitude' => -7.36,
                'pickup_longitude' => 112.73,
                'pickup_radius_km' => 3,
                'expired_at' => null,
            ],
            [
                'user_id' => $siti->id,
                'item_category_id' => $categories['perlengkapan-sekolah-buku']->id,
                'title' => 'Tas Sekolah & Paket Buku Tulis Baru',
                'description' => '5 paket tas sekolah beserta buku tulis dan alat tulis baru.',
                'condition' => ItemCondition::New,
                'quantity' => 5,
                'unit' => 'pcs',
                'availability_type' => ItemAvailabilityType::InStock,
                'status' => ItemDonationStatus::Available,
                'pickup_province' => 'Jawa Timur',
                'pickup_city' => 'Malang',
                'pickup_district' => 'Lowokwaru',
                'pickup_latitude' => -7.94,
                'pickup_longitude' => 112.61,
                'pickup_radius_km' => 3,
                'expired_at' => null,
            ],
            [
                'user_id' => $siti->id,
                'item_category_id' => $categories['perlengkapan-ibadah-kebersihan']->id,
                'title' => 'Mukena & Sajadah Bersih Siap Pakai',
                'description' => '4 set mukena dan sajadah dalam kondisi sangat baik.',
                'condition' => ItemCondition::GoodUsed,
                'quantity' => 4,
                'unit' => 'pcs',
                'availability_type' => ItemAvailabilityType::InStock,
                'status' => ItemDonationStatus::Available,
                'pickup_province' => 'Jawa Timur',
                'pickup_city' => 'Malang',
                'pickup_district' => 'Klojen',
                'pickup_latitude' => -7.98,
                'pickup_longitude' => 112.63,
                'pickup_radius_km' => 3,
                'expired_at' => null,
            ],
            [
                'user_id' => $budi->id,
                'item_category_id' => $categories['peralatan-rumah-tangga-lainnya']->id,
                'title' => 'Kipas Angin Berdiri Normal & Terawat',
                'description' => '1 unit kipas angin berdiri masih berfungsi normal dengan 3 kecepatan.',
                'condition' => ItemCondition::GoodUsed,
                'quantity' => 1,
                'unit' => 'pcs',
                'availability_type' => ItemAvailabilityType::SingleItem,
                'status' => ItemDonationStatus::Available,
                'pickup_province' => 'Jawa Timur',
                'pickup_city' => 'Gresik',
                'pickup_district' => 'Kebomas',
                'pickup_latitude' => -7.17,
                'pickup_longitude' => 112.63,
                'pickup_radius_km' => 3,
                'expired_at' => null,
            ],
            [
                'user_id' => $siti->id,
                'item_category_id' => $categories['pakaian']->id,
                'title' => 'Seragam Sekolah SD Ukuran L (Sudah Habis)',
                'description' => 'Seragam SD bersih layak pakai yang sudah selesai disalurkan.',
                'condition' => ItemCondition::GoodUsed,
                'quantity' => 6,
                'unit' => 'pcs',
                'availability_type' => ItemAvailabilityType::InStock,
                'status' => ItemDonationStatus::Unavailable,
                'pickup_province' => 'Jawa Timur',
                'pickup_city' => 'Surabaya',
                'pickup_district' => 'Wonokromo',
                'pickup_latitude' => -7.30,
                'pickup_longitude' => 112.74,
                'pickup_radius_km' => 3,
                'expired_at' => null,
            ],
        ];

        foreach ($items as $itemData) {
            $attributes = ItemDonation::factory()->make($itemData)->toArray();

            ItemDonation::updateOrCreate(
                [
                    'user_id' => $itemData['user_id'],
                    'title' => $itemData['title'],
                ],
                $attributes
            );
        }
    }
}
