<?php

namespace Database\Seeders;

use App\Models\ItemDonation;
use App\Models\ItemImage;
use Database\Seeders\Concerns\SeedImageHelper;
use Illuminate\Database\Seeder;

class ItemImageSeeder extends Seeder
{
    public function run(): void
    {
        $imageMap = [
            'Paket Mie Instan & Beras 5kg Tersegel' => [
                ['file' => 'item-images/seed/mie-instan-beras-1.jpg', 'label' => 'Paket Mie Instan & Beras 5kg', 'sub' => 'Kondisi: Tersegel Pabrik', 'color' => '#B45309'],
                ['file' => 'item-images/seed/mie-instan-beras-2.jpg', 'label' => 'Detail Tanggal Kedaluwarsa', 'sub' => 'Exp: +90 Hari', 'color' => '#D97706'],
            ],
            'Jaket & Kaos Dewasa Layak Pakai' => [
                ['file' => 'item-images/seed/jaket-kaos-1.jpg', 'label' => 'Jaket & Kaos Dewasa', 'sub' => '10 pcs Bersih & Rapi', 'color' => '#1D4ED8'],
                ['file' => 'item-images/seed/jaket-kaos-2.jpg', 'label' => 'Lipatan Pakaian Siap Kirim', 'sub' => 'Ukuran M - XL', 'color' => '#2563EB'],
            ],
            'Tas Sekolah & Paket Buku Tulis Baru' => [
                ['file' => 'item-images/seed/tas-buku-1.jpg', 'label' => 'Tas Sekolah & Buku Tulis', 'sub' => '5 Paket Baru', 'color' => '#047857'],
                ['file' => 'item-images/seed/tas-buku-2.jpg', 'label' => 'Isi Alat Tulis Lengkap', 'sub' => 'Untuk SD & SMP', 'color' => '#059669'],
            ],
            'Mukena & Sajadah Bersih Siap Pakai' => [
                ['file' => 'item-images/seed/mukena-sajadah-1.jpg', 'label' => 'Mukena & Sajadah Bersih', 'sub' => '4 Set Layak Pakai', 'color' => '#7C3AED'],
            ],
            'Kipas Angin Berdiri Normal & Terawat' => [
                ['file' => 'item-images/seed/kipas-angin-1.jpg', 'label' => 'Kipas Angin Berdiri', 'sub' => 'Berfungsi Normal 3 Speed', 'color' => '#0369A1'],
                ['file' => 'item-images/seed/kipas-angin-2.jpg', 'label' => 'Detail Tombol & Kabel', 'sub' => 'Unit Terawat', 'color' => '#0284C7'],
            ],
            'Seragam Sekolah SD Ukuran L (Sudah Habis)' => [
                ['file' => 'item-images/seed/seragam-sd-1.jpg', 'label' => 'Seragam Sekolah SD', 'sub' => 'Status: Sudah Habis', 'color' => '#475569'],
            ],
            'Selimut Bayi & Perlengkapan Hangat' => [
                ['file' => 'item-images/seed/selimut-bayi-1.jpg', 'label' => 'Selimut Bayi Katun', 'sub' => 'Menunggu Moderasi', 'color' => '#DB2777'],
            ],
            'Kompor Portable Gas Kaleng' => [
                ['file' => 'item-images/seed/kompor-portable-1.jpg', 'label' => 'Kompor Portable + Koper', 'sub' => 'Menunggu Moderasi', 'color' => '#EA580C'],
            ],
            'Kemeja Kerja Bekas (Kondisi Sobek)' => [
                ['file' => 'item-images/seed/kemeja-sobek-1.jpg', 'label' => 'Kemeja Kerja (Ditolak)', 'sub' => 'Tidak Memenuhi Standar', 'color' => '#64748B'],
            ],
        ];

        $items = ItemDonation::all()->keyBy('title');

        foreach ($imageMap as $title => $images) {
            $item = $items->get($title);
            if ($item === null) {
                continue;
            }

            foreach ($images as $index => $img) {
                $path = SeedImageHelper::ensureImage(
                    $img['file'],
                    $img['label'],
                    $img['sub'],
                    $img['color'],
                    800,
                    600
                );

                ItemImage::updateOrCreate(
                    [
                        'item_donation_id' => $item->id,
                        'image_path' => $path,
                    ],
                    [
                        'is_primary' => $index === 0,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}
