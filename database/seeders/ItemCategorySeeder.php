<?php

namespace Database\Seeders;

use App\Enums\ItemCategoryType;
use App\Enums\ItemCondition;
use App\Models\ItemCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ItemCategorySeeder extends Seeder
{
    public function run(): void
    {
        $medicineId = ItemCategory::withTrashed()
            ->where('slug', 'obat-obatan-kesehatan')
            ->value('id');

        if ($medicineId !== null) {
            $inUse = Schema::hasTable('item_donations')
                && DB::table('item_donations')->where('item_category_id', $medicineId)->exists();

            if (! $inUse) {
                ItemCategory::withTrashed()->where('id', $medicineId)->forceDelete();
            }
        }

        $categories = [
            [
                'parent_id' => null,
                'slug' => 'makanan-instan',
                'name' => 'Makanan Instan',
                'description' => 'Makanan kemasan dan bahan pangan tahan lama yang masih tersegel.',
                'examples' => 'Mie instan, beras kemasan, sarden kaleng, biskuit kaleng, susu UHT',
                'type' => ItemCategoryType::FOOD,
                'unit' => 'kardus',
                'default_unit' => 'kardus',
                'min_quantity' => 1,
                'guidelines' => [
                    'Kemasan harus utuh, tidak bocor, dan masih tersegel pabrik.',
                    'Tanggal kedaluwarsa minimal 30 hari dari tanggal posting.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => true,
                'min_expiry_days' => 30,
                'icon' => 'utensils',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'parent_id' => null,
                'slug' => 'pakaian',
                'name' => 'Pakaian',
                'description' => 'Pakaian baru atau layak pakai yang bersih dan tidak sobek.',
                'examples' => 'Baju dewasa, pakaian anak, jaket, celana, selimut bersih',
                'type' => ItemCategoryType::GOODS,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'guidelines' => [
                    'Pastikan pakaian sudah dicuci bersih dan siap pakai.',
                    'Tidak ada robekan besar atau noda permanen.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'icon' => 'shirt',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'parent_id' => null,
                'slug' => 'perlengkapan-sekolah-buku',
                'name' => 'Perlengkapan Sekolah & Buku',
                'description' => 'Buku bacaan, buku pelajaran, tas sekolah, dan alat tulis.',
                'examples' => 'Tas sekolah, buku cerita anak, buku tulis baru, pensil, seragam sekolah',
                'type' => ItemCategoryType::GOODS,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'guidelines' => [
                    'Halaman buku masih lengkap dan terbaca dengan baik.',
                    'Tas dan perlengkapan sekolah masih berfungsi normal.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'icon' => 'book',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'parent_id' => null,
                'slug' => 'perlengkapan-ibadah-kebersihan',
                'name' => 'Perlengkapan Ibadah & Kebersihan',
                'description' => 'Perlengkapan ibadah dan kebutuhan kebersihan harian.',
                'examples' => 'Mukena, sarung, sajadah, Al-Quran, sabun mandi, sampo, handuk baru',
                'type' => ItemCategoryType::GOODS,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'guidelines' => [
                    'Perlengkapan ibadah dalam kondisi bersih dan rapi.',
                    'Produk kebersihan diri seperti sabun atau pasta gigi wajib baru dan tersegel.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'icon' => 'sparkles',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'parent_id' => null,
                'slug' => 'peralatan-rumah-tangga-lainnya',
                'name' => 'Peralatan Rumah Tangga & Lainnya',
                'description' => 'Peralatan rumah tangga layak pakai dan kebutuhan harian lainnya.',
                'examples' => 'Kompor portable, kipas angin, magic com, panci, tikar lipat',
                'type' => ItemCategoryType::GOODS,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'guidelines' => [
                    'Peralatan elektronik atau masak harus berfungsi aman tanpa kebocoran/korsleting.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'icon' => 'home',
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            ItemCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
