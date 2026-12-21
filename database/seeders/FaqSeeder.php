<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'Bagaimana cara berdonasi uang di DonDu?',
                'answer' => 'Pilih kampanye yang ingin Anda bantu, klik tombol Donasi Sekarang, masukkan nominal donasi, lalu pilih metode pembayaran (QRIS, Virtual Account, atau E-Wallet). Donasi akan otomatis terverifikasi setelah pembayaran berhasil.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'question' => 'Apakah saya bisa berdonasi secara anonim?',
                'answer' => 'Ya, pada halaman pembayaran Anda dapat mencentang opsi Donasi sebagai Anonim sehingga nama Anda akan ditampilkan sebagai Hamba Allah atau Anonim di halaman publik kampanye.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'question' => 'Bagaimana cara kerja donasi barang P2P di DonDu?',
                'answer' => 'Pengguna dapat memposting barang layak pakai atau makanan tersegel ke katalog Donasi Barang. Setelah lolos moderasi admin, penerima yang membutuhkan dapat menghubungi pemilik barang melalui fitur Chat untuk menyepakati titik temu atau pengambilan.',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'question' => 'Apa syarat untuk menjadi Fundraiser terverifikasi?',
                'answer' => 'Anda harus memiliki akun aktif, melengkapi verifikasi identitas (foto KTP dan selfie wajah untuk pencocokan KYC), memasukkan data rekening bank atas nama sendiri, serta menyelesaikan verifikasi email.',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'question' => 'Berapa lama proses verifikasi pengajuan Fundraiser dan Kampanye?',
                'answer' => 'Tim admin DonDu akan meninjau pengajuan KYC maupun draf kampanye dalam waktu maksimal 1x24 jam hari kerja.',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'question' => 'Bagaimana transparansi pencairan dan penggunaan dana?',
                'answer' => 'Setiap pencairan dana yang disetujui admin wajib disertai bukti transfer dan laporan penggunaan dana beserta foto nota belanja yang dapat dilihat langsung oleh publik di halaman detail kampanye.',
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($faqs as $faqData) {
            Faq::updateOrCreate(
                ['question' => $faqData['question']],
                $faqData
            );
        }
    }
}
