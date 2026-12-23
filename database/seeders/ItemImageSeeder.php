<?php

namespace Database\Seeders;

use App\Models\ItemDonation;
use App\Models\ItemImage;
use App\Models\User;
use Database\Seeders\Concerns\SeedImageHelper;
use Illuminate\Database\Seeder;

class ItemImageSeeder extends Seeder
{
    public function run(): void
    {
        $imageMap = [
            'budi.verified@dondu.id' => [
                'Paket Mie Instan & Beras 5kg Tersegel' => [
                    'mie-instan-beras-1',
                    'mie-instan-beras-2',
                ],
                'Jaket & Kaos Dewasa Layak Pakai' => [
                    'jaket-kaos-1',
                    'jaket-kaos-2',
                ],
                'Kipas Angin Berdiri Normal & Terawat' => [
                    'kipas-angin-1',
                    'kipas-angin-2',
                ],
            ],
            'siti.verified@dondu.id' => [
                'Tas Sekolah & Paket Buku Tulis Baru' => [
                    'tas-buku-1',
                    'tas-buku-2',
                ],
                'Mukena & Sajadah Bersih Siap Pakai' => [
                    'mukena-sajadah-1',
                ],
                'Seragam Sekolah SD Ukuran L (Sudah Habis)' => [
                    'seragam-sd-1',
                ],
            ],
            'andi.user@dondu.id' => [
                'Selimut Bayi & Perlengkapan Hangat' => [
                    'selimut-bayi-1',
                ],
                'Kemeja Kerja Bekas (Kondisi Sobek)' => [
                    'kemeja-sobek-1',
                ],
            ],
            'rina.user@dondu.id' => [
                'Kompor Portable Gas Kaleng' => [
                    'kompor-portable-1',
                ],
            ],
        ];

        $users = User::whereIn('email', array_keys($imageMap))->get()->keyBy('email');

        foreach ($imageMap as $email => $items) {
            $user = $users->get($email);

            if ($user === null) {
                continue;
            }

            foreach ($items as $title => $files) {
                $item = ItemDonation::where('user_id', $user->id)
                    ->where('title', $title)
                    ->first();

                if ($item === null) {
                    continue;
                }

                foreach ($files as $index => $file) {
                    $path = SeedImageHelper::publish('items', $file, 'item-images/seed');

                    if ($path === null) {
                        continue;
                    }

                    ItemImage::firstOrCreate(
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
}
