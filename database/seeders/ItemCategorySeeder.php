<?php

namespace Database\Seeders;

use App\Enums\ItemCategoryType;
use App\Enums\ItemCondition;
use App\Models\ItemCategory;
use Illuminate\Database\Seeder;

class ItemCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'slug' => 'makanan-instan',
                'name' => 'Makanan Instan',
                'type' => ItemCategoryType::FOOD->value,
                'unit' => 'kardus',
                'default_unit' => 'kardus',
                'min_quantity' => 1,
                'description' => 'Diprioritaskan untuk kebutuhan konsumsi di posko.',
                'examples' => 'mi instan, makanan kemasan',
                'guidelines' => [
                    'Minimum: Minimal 1 kardus.',
                    'Kemasan utuh, masih baik, tidak rusak.',
                    'Belum kadaluwarsa (minimal 30 hari sebelum tanggal kedaluwarsa).',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => true,
                'min_expiry_days' => 30,
                'requires_medicine_type' => false,
            ],
            [
                'slug' => 'minuman',
                'name' => 'Minuman',
                'type' => ItemCategoryType::FOOD->value,
                'unit' => 'kardus',
                'default_unit' => 'kardus',
                'min_quantity' => 1,
                'description' => 'Barang harus mudah disimpan dan siap digunakan.',
                'examples' => 'air mineral, minuman kemasan',
                'guidelines' => [
                    'Minimum: Minimal 1 kardus.',
                    'Kemasan utuh, masih baik, tidak rusak.',
                    'Belum kadaluwarsa (minimal 30 hari sebelum tanggal kedaluwarsa).',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => true,
                'min_expiry_days' => 30,
                'requires_medicine_type' => false,
            ],
            [
                'slug' => 'pakaian-alas-kaki',
                'name' => 'Pakaian & Alas Kaki',
                'type' => ItemCategoryType::GOODS->value,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'description' => 'Dapat digunakan untuk membantu kebutuhan penerima di posko.',
                'examples' => 'baju layak pakai, seragam sekolah, selimut, mukena/sarung, sepatu',
                'guidelines' => [
                    'Minimum: Minimal 1 pcs.',
                    'Bersih, layak pakai, tidak sobek, tidak bernoda berat, dan tidak rusak.',
                    'Ukuran dan jenis pakaian dapat dicantumkan pada detail barang.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'requires_medicine_type' => false,
            ],
            [
                'slug' => 'perlengkapan-bayi-anak',
                'name' => 'Perlengkapan Bayi & Anak',
                'type' => ItemCategoryType::GOODS->value,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'description' => 'Mendukung kebutuhan harian bayi dan anak di lokasi terdampak.',
                'examples' => 'popok/diapers, perlengkapan mandi bayi, kereta dorong',
                'guidelines' => [
                    'Minimum: Minimal 1 pcs.',
                    'Popok dan perlengkapan mandi wajib baru dan tersegel.',
                    'Kereta dorong atau perlengkapan lainnya wajib bersih, aman, dan berfungsi baik.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'requires_medicine_type' => false,
            ],
            [
                'slug' => 'obat-obatan-kesehatan',
                'name' => 'Obat-obatan & Kesehatan',
                'type' => ItemCategoryType::GOODS->value,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'description' => 'Mendukung penanganan kesehatan dasar dan pertolongan pertama.',
                'examples' => 'obat P3K, masker, vitamin, pembalut, perlengkapan medis ringan',
                'guidelines' => [
                    'Minimum: Minimal 1 pcs.',
                    'Wajib baru, kemasan utuh, dan masih tersegel.',
                    'Belum kadaluwarsa (minimal 90 hari sebelum tanggal kedaluwarsa).',
                    'Hanya menerima obat bebas, obat bebas terbatas, vitamin/suplemen, atau perlengkapan P3K (bukan obat resep dokter).',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => true,
                'min_expiry_days' => 90,
                'requires_medicine_type' => true,
            ],
            [
                'slug' => 'perlengkapan-sekolah-buku',
                'name' => 'Perlengkapan Sekolah & Buku',
                'type' => ItemCategoryType::GOODS->value,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'description' => 'Membantu keberlangsungan aktivitas belajar anak-anak.',
                'examples' => 'tas, buku tulis, alat tulis, buku bacaan/pelajaran',
                'guidelines' => [
                    'Minimum: Minimal 1 pcs.',
                    'Masih layak pakai, tidak rusak, dan halaman buku lengkap.',
                    'Buku tulis dan alat tulis diutamakan dalam kondisi baru.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'requires_medicine_type' => false,
            ],
            [
                'slug' => 'perlengkapan-ibadah-kebersihan',
                'name' => 'Perlengkapan Ibadah & Kebersihan',
                'type' => ItemCategoryType::GOODS->value,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'description' => 'Mendukung kebutuhan ibadah dan kebersihan diri harian.',
                'examples' => "Al-Qur'an, sajadah, sabun, sampo, pasta gigi, handuk",
                'guidelines' => [
                    'Minimum: Minimal 1 pcs.',
                    'Perlengkapan kebersihan (sabun, sampo, pasta gigi) wajib baru dan tersegel.',
                    'Perlengkapan ibadah wajib bersih, rapi, dan layak digunakan.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'requires_medicine_type' => false,
            ],
            [
                'slug' => 'peralatan-rumah-tangga-lainnya',
                'name' => 'Peralatan Rumah Tangga & Lainnya',
                'type' => ItemCategoryType::GOODS->value,
                'unit' => 'pcs',
                'default_unit' => 'pcs',
                'min_quantity' => 1,
                'description' => 'Membantu kebutuhan dasar rumah tangga dan perlengkapan umum.',
                'examples' => 'alat masak, kasur lipat, tenda, atau barang umum di luar kategori di atas',
                'guidelines' => [
                    'Minimum: Minimal 1 pcs.',
                    'Berfungsi dengan baik, bersih, aman, dan tidak rusak.',
                    'Cantumkan detail barang pada catatan donasi.',
                ],
                'allowed_conditions' => [
                    ItemCondition::New->value,
                    ItemCondition::GoodUsed->value,
                    ItemCondition::Sealed->value,
                ],
                'requires_expiry' => false,
                'min_expiry_days' => 0,
                'requires_medicine_type' => false,
            ],
        ];

        $slugs = array_column($categories, 'slug');

        ItemCategory::query()
            ->where(function ($query) use ($slugs): void {
                $query->whereNull('slug')
                    ->orWhereNotIn('slug', $slugs);
            })
            ->delete();

        foreach ($categories as $category) {
            $record = ItemCategory::withTrashed()->updateOrCreate(
                ['slug' => $category['slug']],
                $category,
            );

            if ($record->trashed()) {
                $record->restore();
            }
        }
    }
}
