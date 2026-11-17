<?php

namespace Database\Seeders;

use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignQuestion;
use App\Models\FundraiserApplication;
use App\Models\ItemCategory;
use App\Models\ItemClaim;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\ItemImage;
use App\Models\Location;
use App\Models\MoneyDonation;
use App\Models\PaymentLog;
use App\Models\UsageReport;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Pengguna Dummy
        $admin = User::create([
            'name' => 'Administrator',
            'email' => 'admin@dondu.id',
            'password' => Hash::make('password123'),
            'phone' => '081234567890',
            'role' => 'admin',
            'fundraiser_status' => 'approved',
            'address' => 'Jl. Merdeka No. 1, Jakarta Pusat',
            'avatar' => 'uploads/avatars/admin.png',
            'email_verified_at' => now(),
        ]);

        $fundraiser = User::create([
            'name' => 'Yayasan Peduli Sesama',
            'email' => 'fundraiser@dondu.id',
            'password' => Hash::make('password123'),
            'phone' => '081298765432',
            'role' => 'user',
            'fundraiser_status' => 'approved',
            'address' => 'Jl. Kemanusiaan No. 10, Bandung',
            'avatar' => 'uploads/avatars/fundraiser.png',
            'email_verified_at' => now(),
        ]);

        $donatur = User::create([
            'name' => 'Aziel Donatur',
            'email' => 'donatur@dondu.id',
            'password' => Hash::make('password123'),
            'phone' => '081311223344',
            'role' => 'user',
            'fundraiser_status' => null,
            'address' => 'Jl. Merpati No. 5, Surabaya',
            'avatar' => 'uploads/avatars/donatur.png',
            'email_verified_at' => now(),
        ]);

        // 2. Data Pengajuan Fundraiser
        FundraiserApplication::create([
            'user_id' => $fundraiser->id,
            'ktp_number' => '3201123456780001',
            'ktp_image_url' => 'uploads/ktp/dummy_ktp.jpg',
            'bank_name' => 'Bank Central Asia (BCA)',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan Peduli Sesama',
            'agreed_terms' => true,
            'status' => 'approved',
            'admin_notes' => 'Dokumen terverifikasi oleh Admin.',
            'reviewed_at' => now(),
        ]);

        // 3. Kategori Kampanye
        $catBencana = CampaignCategory::create([
            'name' => 'Bencana Alam',
            'slug' => 'bencana-alam',
            'icon' => 'shield-alert',
        ]);
        CampaignCategory::create([
            'name' => 'Panti Asuhan',
            'slug' => 'panti-asuhan',
            'icon' => 'home-heart',
        ]);
        CampaignCategory::create([
            'name' => 'Medis & Kesehatan',
            'slug' => 'medis-kesehatan',
            'icon' => 'heart-pulse',
        ]);
        CampaignCategory::create([
            'name' => 'Pendidikan',
            'slug' => 'pendidikan',
            'icon' => 'school',
        ]);
        CampaignCategory::create([
            'name' => 'Sosial & Kemanusiaan',
            'slug' => 'sosial-kemanusiaan',
            'icon' => 'hand-heart',
        ]);

        // 4. Kategori Barang & Makanan
        ItemCategory::create([
            'name' => 'Sembako & Makanan Pokok',
            'type' => 'makanan',
            'icon' => 'utensils',
        ]);
        $catPakaian = ItemCategory::create([
            'name' => 'Pakaian Layak Pakai',
            'type' => 'barang',
            'icon' => 'shirt',
        ]);
        ItemCategory::create([
            'name' => 'Buku & Alat Tulis',
            'type' => 'barang',
            'icon' => 'book',
        ]);
        ItemCategory::create([
            'name' => 'Obat-obatan & Medis',
            'type' => 'barang',
            'icon' => 'pill',
        ]);
        ItemCategory::create([
            'name' => 'Makanan Cepat Saji / Siap Santap',
            'type' => 'makanan',
            'icon' => 'bowl-rice',
        ]);

        // 5. Kampanye Contoh
        $campaign = Campaign::create([
            'user_id' => $fundraiser->id,
            'category_id' => $catBencana->id,
            'title' => 'Bantu Korban Banjir Bandang dan Tanah Longsor',
            'slug' => 'bantu-korban-banjir-bandang-dan-tanah-longsor',
            'description' => 'Penggalangan donasi darurat uang dan kebutuhan logistik barang bagi para penyintas bencana alam.',
            'poster_url' => 'uploads/campaigns/banjir_bandang.jpg',
            'purpose' => 'Menyalurkan bantuan pangan darurat, selimut hangat, dan perbaikan posko pengungsian.',
            'beneficiaries' => '350 Kepala Keluarga di Desa Sukamaju',
            'fund_usage_plan' => '60% paket logistik dan pangan, 40% perlengkapan darurat posko.',
            'donation_type' => 'keduanya',
            'target_amount' => 50000000.00,
            'collected_amount' => 1500000.00,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => 'aktif',
        ]);

        // 6. Posko Lokasi
        $location = Location::create([
            'campaign_id' => $campaign->id,
            'name' => 'Posko Utama Dondu Balai Desa Sukamaju',
            'address' => 'Jl. Raya Sukamaju KM 5, Sukabumi',
            'city' => 'Sukabumi',
            'latitude' => -6.92112345,
            'longitude' => 106.92754321,
            'pic_name' => 'Ahmad Solihin',
            'pic_phone' => '081234455667',
            'operational_hours' => '08:00 - 17:00 WIB',
            'is_active' => true,
        ]);

        // 7. Bookmark
        Bookmark::create([
            'user_id' => $donatur->id,
            'campaign_id' => $campaign->id,
        ]);

        // 8. Q&A Kampanye
        CampaignQuestion::create([
            'campaign_id' => $campaign->id,
            'user_id' => $donatur->id,
            'question_text' => 'Apakah bantuan barang bisa langsung diantar atau dikirim via kurir ekspedisi ke posko?',
            'answer_text' => 'Bisa kak, silakan kirim ke alamat posko yang tertera dan cantumkan nama PIC posko.',
            'answered_at' => now(),
        ]);

        // 9. Pengajuan Pencairan Dana (Withdrawal)
        Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 1000000.00,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'purpose_note' => 'Pencairan tahap 1 untuk pembelian logistik darurat beras dan obat-obatan.',
            'proof_transfer_url' => 'uploads/withdrawals/transfer_bukti_01.jpg',
            'status' => 'transferred',
            'admin_notes' => 'Pencairan telah disetujui dan ditransfer.',
            'processed_at' => now(),
        ]);

        // 10. Laporan Penggunaan Dana (UsageReport)
        UsageReport::create([
            'campaign_id' => $campaign->id,
            'title' => 'Laporan Penyaluran Bantuan Sembako Tahap 1',
            'description' => 'Pembelian dan distribusi 50 karung beras medium dan kebutuhan dapur umum di posko.',
            'amount_used' => 1000000.00,
            'receipt_image_url' => 'uploads/reports/struk_pembelian_sembako.jpg',
            'reported_at' => now(),
        ]);

        // 11. Transaksi Donasi Uang & Payment Log
        $moneyDonation = MoneyDonation::create([
            'user_id' => $donatur->id,
            'campaign_id' => $campaign->id,
            'transaction_code' => 'TRX-20261117-001',
            'amount' => 500000.00,
            'donor_name' => 'Budi Donatur',
            'is_anonymous' => false,
            'message' => 'Semoga lekas surut dan para korban diberikan ketabahan serta kesehatan.',
            'payment_status' => 'paid',
        ]);

        PaymentLog::create([
            'money_donation_id' => $moneyDonation->id,
            'external_reference' => 'MID-ORDER-20261117-001',
            'payment_channel' => 'qris',
            'raw_payload' => [
                'transaction_id' => 'midtrans-mock-001',
                'order_id' => 'MID-ORDER-20261117-001',
                'gross_amount' => '500000.00',
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
            ],
            'webhook_status' => 'success',
            'received_at' => now(),
        ]);

        // 12. Transaksi Donasi Barang
        $itemDonation = ItemDonation::create([
            'user_id' => $donatur->id,
            'campaign_id' => $campaign->id,
            'item_category_id' => $catPakaian->id,
            'item_name' => 'Selimut Hangat Dewasa & Anak',
            'total_quantity' => 10,
            'unit' => 'lembar',
            'condition' => 'bekas_sangat_baik',
            'expired_at' => null,
            'description' => 'Selimut tebal bahan fleece kondisi bersih sudah dicuci wangi dan diplastik rapi.',
            'status' => 'verified',
        ]);

        // 13. Alokasi Donasi Barang ke Posko
        ItemDonationLocation::create([
            'item_donation_id' => $itemDonation->id,
            'location_id' => $location->id,
            'allocated_quantity' => 10,
            'dropoff_schedule' => now()->addDays(2),
            'status' => 'received',
            'received_at' => now(),
        ]);

        // 14. Foto Dokumentasi Barang
        ItemImage::create([
            'item_donation_id' => $itemDonation->id,
            'image_url' => 'uploads/items/selimut_fleece.jpg',
            'is_primary' => true,
        ]);

        // 15. Klaim Barang Donasi
        ItemClaim::create([
            'item_donation_id' => $itemDonation->id,
            'user_id' => $admin->id,
            'location_id' => $location->id,
            'quantity_claimed' => 2,
            'claim_date' => now(),
            'status' => 'approved',
            'notes' => 'Klaim untuk disalurkan ke keluarga lansia di tenda B.',
        ]);
    }
}
