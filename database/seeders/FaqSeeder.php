<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Seed default FAQ entries for the help page.
     */
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'Apa saja bentuk donasi yang bisa diberikan di Dondu?',
                'answer' => 'Di DonDu, Anda dapat berdonasi dalam bentuk uang maupun barang sesuai kebutuhan masing-masing campaign. Beberapa campaign juga menerima kedua jenis donasi sekaligus.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'question' => 'Bagaimana cara melakukan donasi uang?',
                'answer' => 'Pilih campaign yang ingin Anda bantu, klik tombol Donasi Uang, masukkan nominal serta metode pembayaran yang diinginkan, lalu selesaikan pembayaran sesuai instruksi yang muncul.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'question' => 'Bagaimana cara melakukan donasi barang?',
                'answer' => 'Pilih campaign bertipe donasi barang, pilih kebutuhan barang beserta jumlah, kondisi, dan lokasi posko penyerahan. Setelah konfirmasi, Anda akan mendapatkan kode donasi/QR untuk diserahkan ke posko terkait.',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'question' => 'Bagaimana saya mengetahui campaign yang saya pilih sudah terverifikasi?',
                'answer' => 'Setiap campaign yang tampil di halaman katalog publik telah melalui proses verifikasi identitas penggalang dana (KYC) dan peninjauan kelayakan oleh tim Admin DonDu.',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'question' => 'Pembayaran saya gagal, apa yang harus dilakukan?',
                'answer' => 'Cek kembali status transaksi di menu riwayat donasi. Jika dana sudah terpotong namun status belum berubah, tunggu maksimal 1x24 jam atau hubungi tim bantuan dengan menyertakan bukti pembayaran.',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'question' => 'Apakah laporan penggunaan donasi bisa saya lihat?',
                'answer' => 'Ya, seluruh laporan penggunaan dana dan penyaluran barang dapat dilihat secara transparan pada halaman detail masing-masing campaign maupun menu transparansi penyaluran.',
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::firstOrCreate(
                ['question' => $faq['question']],
                $faq
            );
        }
    }
}
