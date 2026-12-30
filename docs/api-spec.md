# API Specification DonDu

Spesifikasi ringkas REST API DonDu. API melayani donasi uang (mode simulasi MVP) dan barang, verifikasi fundraiser, pencairan, transparansi, komentar campaign, serta administrasi platform.

## Informasi umum

| Item | Nilai |
|---|---|
| Base URL acuan | `/api` |
| Format | `application/json` |
| Upload | `POST /api/uploads` (`multipart/form-data`) untuk `poster`, `item_image`, `usage_report`, `transfer_proof`, `chat_image`, dan `avatar` (maks. `5120 KB`) |
| Authentication | Laravel Sanctum access token (`Bearer {token}`); refresh token hanya untuk `POST /auth/refresh` |
| Role | `user`, `admin` |
| Stack | Laravel 13 (`^13.17`), PHP 8.3, SQLite (default lokal di `.env.example`) / PostgreSQL (Supabase) / MySQL |
| Payment Gateway | **Simulated** (default MVP) atau **Midtrans Core API** (Sandbox/Production) via `PAYMENT_GATEWAY_DRIVER` |

Response sukses maupun error mengikuti envelope `meta`, `data`, dan `success`.

1. **Response sukses** (jika ada paginasi, `pagination` berisi `current_page`, `per_page`, `total`, `last_page` di dalam `meta`):

```json
{
  "meta": {
    "code": 200,
    "status": "success",
    "message": "Pesan sukses",
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 50,
      "last_page": 4
    }
  },
  "data": {},
  "success": true
}
```

2. **Response error (`400`, `401`, `403`, `404`, `422`, `429`, `500`, `502`)** (`errors` di dalam `meta` hanya disertakan untuk error validasi `422`):

```json
{
  "meta": {
    "code": 422,
    "status": "error",
    "message": "Pesan error",
    "errors": {}
  },
  "data": null,
  "success": false
}
```

## Status enum (English `snake_case`)

| Domain | Nilai |
|---|---|
| Account status | `active`, `inactive`, `under_review` |
| Fundraiser status | `none`, `draft`, `pending`, `pending_verification`, `revision_needed`, `approved`, `rejected` |
| Campaign status | `draft`, `pending_verification`, `revision_needed`, `active`, `completed`, `deactivated`, `rejected` |
| Donation type | `money` (campaign hanya memakai donasi uang; `donation_type` otomatis diisi `money`) |
| Item category type | `food`, `goods` |
| Item condition | `new`, `good_used`, `sealed` |
| Item availability | `single_item`, `in_stock` |
| Money donation | `pending`, `paid`, `failed`, `expired` |
| Item donation | `draft`, `pending_moderation`, `available`, `unavailable`, `rejected` |
| Withdrawal | `pending`, `approved`, `processing`, `disbursed`, `rejected` |
| Usage report type | `money` |

## Modul API

### Publik, autentikasi, dan eksplorasi

- `POST /auth/register/send-otp`, `POST /auth/register/resend-otp`, `POST /auth/register/verify-otp`, `POST /auth/register` alur registrasi berbasis OTP & `registration_token`.
- `POST /auth/login` mengembalikan identitas user dan status fundraiser. `POST /auth/login` dan `POST /auth/google/exchange` mengembalikan `token`, `token_type`, `expires_at`, `refresh_token`, dan `refresh_expires_at`. Access token berlaku sesuai `SANCTUM_ACCESS_TOKEN_TTL` (default `60` menit), sedangkan refresh token berlaku sesuai `SANCTUM_REFRESH_TOKEN_TTL` (default `20160` menit).
- `POST /auth/refresh` menerima `{ "refresh_token": "..." }`, memvalidasi token refresh yang masih aktif, lalu merotasi dan mengembalikan pasangan access/refresh token baru.
- `GET /auth/google/redirect`, `GET /auth/google/callback`, `POST /auth/google/exchange` autentikasi Google OAuth (callback redirect `?code={one-time-google-exchange-code}` atau `?error=google_authentication_failed|account_inactive`, lalu frontend menukar code sekali pakai via `POST /auth/google/exchange`). Jika user sudah terdaftar, exchange mengembalikan `requires_registration: false` beserta pasangan token (dan mengisi `avatar` dari Google hanya jika `avatar` user masih kosong/`null`). Jika user belum terdaftar (berdasarkan `google_id` atau `email`), exchange tidak membuat baris `users` dan mengembalikan `200` dengan `{ "requires_registration": true, "registration_token", "email", "name", "avatar" }` (token berlaku 15 menit, sekali pakai). Frontend lalu mengirim `name` dan `phone` ke `POST /auth/google/complete-registration` untuk membuat akun (`201`, struktur login standar dengan `requires_registration: false`, `avatar`, `token`, `refresh_token`).
- `POST /auth/forgot-password`, `POST /auth/forgot-password/resend-otp`, `POST /auth/forgot-password/verify-otp`, `POST /auth/reset-password` alur reset kata sandi.
- Endpoint pengiriman OTP registrasi dan reset password tidak membedakan email terdaftar/tidak terdaftar dalam status atau bentuk response; OTP hanya dikirim jika alamat tersebut memenuhi syarat.
- `POST /auth/logout` mencabut access token aktif; kirim `{ "refresh_token": "..." }` secara opsional untuk mencabut refresh token pasangan sesi.
- `GET /master-data` mengambil data master (kategori campaign dan kategori barang). *(Endpoint `GET /landing` telah dihapus).*
- `GET /item-categories` mengambil kategori barang publik (query: `type`, `parent_id`, `only_roots`, `tree`, `search`).
- `GET /faqs` menampilkan daftar FAQ publik.
- `GET /campaigns` menampilkan campaign `active` dengan pencarian, kategori, dan jenis donasi (`campaigns` menyimpan `donor_count`, tanpa `slug`).
- `GET /campaigns/{id}` menampilkan detail campaign, transparansi (`disbursements`, `usage_reports`), `recent_donations`, `comments_count`, dan 10 komentar terbaru (`campaign_comments`) dengan maksimal 10 balasan per komentar. Balasan berikutnya tersedia melalui `GET /comments/{id}/replies?per_page=...`. Detail publik tidak memuat telepon fundraiser atau rincian rekening, bukti transfer, dan catatan admin.
- `GET /disbursements` menampilkan feed publik laporan penyaluran/penggunaan terbaru dari campaign `active`/`completed`.

### Akun, upload, bookmark, dan komentar campaign

- `GET/PUT /profile` membaca atau memperbarui profil dan pengaturan keamanan. `GET /profile` menyertakan `is_google_account`, `verified_identity` (null atau `full_name`, `nik_masked`, `birth_place`, `birth_date`, `registration_number` dari `FundraiserApplication` terbaru berstatus `approved`), dan `bank_account` (null atau `bank_name`, `bank_account_holder`, `account_number_masked`).
- `PUT /profile/bank-account` mengubah rekening bank utama (`bank_name`, `bank_account_number`, `bank_account_holder`) untuk fundraiser `approved`; `403` jika belum fundraiser approved, `422` jika masih ada withdrawal `pending`; response berisi `bank_account` termasking.
- `DELETE /profile` menghapus akun permanen (soft delete `users`). Akun manual wajib mengirim `password`; akun Google wajib mengirim `confirmation: "HAPUS"`. Ditolak `422` jika masih ada campaign `draft`/`pending_verification`/`revision_needed`/`active` atau withdrawal `pending`. Item donasi `available` milik user diubah menjadi `unavailable` dan seluruh token Sanctum dicabut.
- `PUT /profile/password` mengubah password (`current_password`, `password`, `password_confirmation`).
- `GET /profile/sessions` dan `DELETE /profile/sessions/{id}` membaca sesi perangkat aktif dan mencabut sesi berdasarkan ID token.
- `GET/PUT /profile/notification-preferences` membaca atau memperbarui preferensi notifikasi (10 toggle: `fundraiser_status_changes`, `fundraiser_revision_requests`, `fundraiser_reminders`, `money_donation_status`, `item_donation_status`, `campaign_updates`, `saved_campaign_reminders`, `login_activity`, `account_data_changes`, `bank_account_changes`; default `true` untuk user baru, merge parsial pada update).
- `GET /notifications`, `PUT /notifications/read-all`, `PUT /notifications/{id}/read` membaca notifikasi user (`unread_count`) dan menandai satu atau seluruh notifikasi telah dibaca.
- `POST /uploads` mengunggah file dengan parameter `type` (`poster`, `item_image`, `usage_report`, `transfer_proof`, `chat_image`, `avatar`; maksimal `5120 KB` untuk seluruh tipe):
  - `poster`, `item_image`, `usage_report`, `avatar` disimpan di disk publik `public` (`visibility: "public"`).
  - `transfer_proof` dan `chat_image` disimpan di disk privat `local` (`visibility: "private"`); field `url` berupa temporary signed URL (berlaku 10 menit) dan akses permanen hanya melalui rute yang memeriksa otorisasi.
- `GET/POST /bookmarks`, `DELETE /bookmarks/{campaignId}` membaca daftar campaign aktif yang di-bookmark, menambah secara idempotent (`{ "campaign_id": 12 }`), atau menghapus bookmark secara idempotent.
- `GET/POST /item-donations/bookmarks`, `DELETE /item-donations/bookmarks/{itemDonationId}` mengelola bookmark donasi barang secara idempotent (`{ "item_donation_id": 12 }`).
- `GET/POST /campaigns/{id}/comments`, `DELETE /comments/{id}` membaca komentar berpaginasi, mengirim komentar/balasan (`parent_id` opsional, sanitasi HTML) dengan `is_fundraiser` (boolean), atau soft-delete komentar (pemilik atau admin).
- `GET /comments/{id}/replies` membaca seluruh balasan komentar utama secara berpaginasi.
- `GET /conversations`, `POST /campaigns/{campaignId}/conversations`, `POST /item-donations/{itemDonationId}/conversations`, `GET/POST /conversations/{id}/messages`, `PUT /conversations/{id}/read`, `PUT /conversations/{id}/favorite`, `DELETE /conversations/{id}` mengelola percakapan privat antara donor dan fundraiser campaign maupun donatur barang (filter `all|unread|favorite`, paginasi pesan, tandai terbaca, favorit, dan arsip).

### Donasi uang (Mode Simulasi MVP & Midtrans Core API)

- `POST /money-donations` membuat transaksi donasi uang dengan `campaign_id`, `amount` (wajib bilangan bulat rupiah minimal `10000`), `payment_method` (18 metode: `qris`, `briva`, `bcava`, `bniva`, `mandiriva`, `permatava`, `cimbva`, `danamonva`, `gopay`, `shopeepay`, `ovo`, `dana`, `indomaret`, `alfamart`, `akulaku`, `kredivo`, `bca_klikpay`, `credit_card`, plus alias seperti `va_bri`/`bri_va`, `cstore_indomaret`, `klikpay`, `cc`/`card`; pada driver Midtrans dibatasi allowlist `MIDTRANS_ENABLED_METHODS`, metode di luar allowlist `422`, gateway error `502`), opsional `card_token_id` (wajib jika `credit_card`), `customer_phone`, `callback_url` (jika diisi harus satu origin dengan `services.frontend.url`), `is_anonymous`, dan `message` (mengembalikan `transaction_code` `DONDU-YYYYMMDD-XXXXXX`, `payment_code`, `payment_url`, dan `expired_at` melalui adapter `PaymentGatewayInterface`).
  - **Minimal nominal per metode:** `10000` (`bcava`, `credit_card`, `indomaret`, `bca_klikpay`), `5000` (`akulaku`), `1000` (metode lainnya).
  - **Driver Simulated (default MVP) & Midtrans Core API:** Keduanya mendukung seluruh 18 metode di atas. Simulated mengembalikan `payment_code` simulasi dan `payment_url` ke halaman simulasi frontend; Midtrans mengembalikan `payment_code` dan `payment_url` asli dari Midtrans (VA number, biller code + bill key, QR string/URL, deeplink).
- `GET /money-donations/history` (dengan filter `type`, `status`, `search`, `per_page`, `page`) mengambil riwayat transaksi user dan `GET /money-donations/{id}` mengambil detail transaksi (pemilik, fundraiser campaign, atau admin).
- `GET /donations/history` mengambil riwayat gabungan donasi uang dan barang milik user (berpaginasi, mendukung filter `type`, `status`, `search`, `per_page`, `page`).
- `POST /webhooks/payment-gateway` menerima callback pembayaran:
  - **Simulated driver:** Header `X-Callback-Token` harus cocok dengan `PAYMENT_CALLBACK_TOKEN` di `.env`.
  - **Midtrans driver:** Payload wajib menyertakan `signature_key` (SHA-512 dari `order_id` + `status_code` + `gross_amount` + `server_key`). Test notification (`transaction_code` berawalan `payment_notif_test_`) langsung mengembalikan `200 OK` tanpa pencarian database.

Callback yang valid mencatat `payment_logs`, mengubah `payment_status` menjadi `paid` (hanya jika `transaction_status` = `settlement`/`capture` dan untuk Midtrans `fraud_status` kosong atau `accept`), dan menambah `collected_amount` serta `donor_count` pada campaign secara atomik; transaksi `expire`/`expired`/`cancel`/`deny`/`failed` tidak menambah saldo campaign.

### Katalog P2P Donasi Barang (Marketplace)

- `GET /item-donations`, `GET /item-donations/filters`, `GET /item-donations/{id}` membaca katalog barang `available`/`unavailable` yang lolos moderasi (mendukung geoly radius search dan opsi filter katalog).
- `GET /my/item-donations` membaca riwayat postingan barang milik sendiri.
- `POST /item-donations`, `PUT /item-donations/{id}`, `POST /item-donations/{id}/submit`, `PATCH /item-donations/{id}/status`, `DELETE /item-donations/{id}` mengelola postingan donasi barang (termasuk draf dan status ketersediaan).

### Fundraiser

- **Alur Terpadu 7-Step KYC Fundraiser** (`/fundraiser-verification/*`):
  - Step 2 (Email OTP): `POST /fundraiser-verification/send-otp`, `POST /fundraiser-verification/resend-otp`, `POST /fundraiser-verification/verify-otp`.
  - Step 3–4 (Automated KYC KTP & Wajah via `https://kyc.dondu.co-id.id`): `POST /fundraiser-verification/kyc` (`multipart/form-data`: `ktp_image`, `selfie_image`; menyimpan `FundraiserApplication` berstatus `draft` dan mengembalikan `extracted_nik` untuk auto-fill).
  - Step 5–6 (Data Diri, Rekening Bank & Submit Akhir): `POST /fundraiser-verification/submit` (`nik` wajib cocok dengan `extracted_nik` hasil KYC, mismatch `422`; mengubah status `draft` → `pending`, menghasilkan `application_number` `PG-000001`).
  - Step 7 & Tracking Status: `GET /fundraiser-verification/status` (status, `application_number`, ringkasan dengan NIK di-mask, hasil KYC, dan `checklist`).
- `GET /my/campaigns` dan `POST /my/campaigns` membaca dan membuat campaign milik fundraiser terverifikasi (`approved`); `donation_type` otomatis `money` dan endpoint lama `/my/campaigns/{campaign}/item-requirements*` serta `/my/campaigns/{campaign}/locations*` sudah tidak tersedia/deprecated.
- `GET/PUT/DELETE /my/campaigns/{id}`, `GET /my/campaigns/{id}/preview`, `POST /my/campaigns/{id}/submit` mengelola, mem-preview, merevisi, dan mengajukan campaign.
- `GET /fundraiser/campaigns/{id}/donations` memonitor progress donasi uang masuk.
- `POST/GET /fundraiser/withdrawals` mengajukan dan membaca pencairan dana (validasi saldo tersedia atomik, anti pencairan ganda `pending`).
- `GET/POST /fundraiser/campaigns/{id}/usage-reports` membaca (dengan filter `status`, `per_page`, `page`) dan mengunggah laporan penggunaan dana (`money`, `amount_used` wajib).

### Admin

- `GET /admin/dashboard` mengambil metrik pengguna, fundraiser, campaign, donasi, dan antrean verifikasi.
- `GET /admin/dashboard/chart` mengambil data grafik dashboard (query `period=day|month|year`, `donation_type=all|money|item`).
- `GET /admin/users`, `GET /admin/users/{id}`, `PUT /admin/users/{id}/status` mengelola akun pengguna (pencabutan token saat `inactive` + pencatatan `audit_logs`).
- `GET /admin/fundraiser-verifications`, `GET /admin/fundraiser-verifications/{id}`, `GET /admin/fundraiser-verifications/{id}/ktp`, `POST /admin/fundraiser-verifications/{id}/approve|reject|revision` meninjau antrean verifikasi fundraiser dan mengakses file KTP privat.
- `GET /admin/campaigns`, `GET /admin/campaigns/{id}`, `POST /admin/campaigns/{id}/approve|reject|revision|deactivate` meninjau antrean persetujuan campaign dan menonaktifkan campaign aktif (`approve`: `admin_notes` opsional maks. 1000; `reject`/`revision`/`deactivate`: `admin_notes` wajib, string min. 5 maks. 1000 karakter).
- `GET/POST/PUT/DELETE /admin/campaign-categories[/{id}]` dan `GET/POST/PUT/DELETE /admin/item-categories[/{id}]` (termasuk `GET /admin/item-categories/{id}`) mengelola master data dengan proteksi relasi (`422` jika masih dipakai) serta pencatatan `audit_logs`.
- `GET/POST/PUT/DELETE /admin/faqs[/{id}]` mengelola FAQ publik.
- `GET /admin/money-donations` memonitor donasi uang berpaginasi.
- `GET /admin/item-donations`, `GET /admin/item-donations/{id}`, `POST /admin/item-donations/{id}/approve|reject` mengelola moderasi donasi barang.
- `GET /admin/withdrawals` dan `PUT /admin/withdrawals/{id}/verify` memproses pencairan (`approved`, `processing`, `disbursed`, atau `rejected`; `transfer_reference` & `proof_transfer_url` wajib saat `disbursed`, `admin_notes` wajib saat `rejected`) serta mencatat `audit_logs`.
- `GET /admin/monitoring` dan `GET /admin/payment-logs` mengaudit transparansi platform dan log webhook pembayaran.
- `GET/POST /admin/notifications` mengelola notifikasi (`notifications`).
- `GET/PUT /admin/settings` membaca dan memperbarui konfigurasi platform (`settings`).

## Contoh kontrak inti

### Membuat donasi uang

```json
{
  "campaign_id": 5,
  "amount": 150000,
  "payment_method": "QRIS",
  "is_anonymous": false,
  "message": "Semoga membantu"
}
```

Response mengembalikan `transaction_code`, `payment_code`, `payment_status: "pending"`, `payment_url`, dan `expired_at`.

### Webhook pembayaran

**Simulated Driver (header `X-Callback-Token`):**

```json
{
  "transaction_code": "DONDU-20261113-0088",
  "gateway_reference": "SIM-9981726354",
  "transaction_status": "settlement",
  "gross_amount": 150000,
  "payment_type": "qris",
  "settlement_time": "2026-11-13T08:34:10Z"
}
```

**Midtrans Core API Driver (payload dengan `signature_key`):**

```json
{
  "transaction_code": "DONDU-20261113-0088",
  "transaction_id": "MID-123456789",
  "transaction_status": "settlement",
  "gross_amount": "150000.00",
  "payment_type": "qris",
  "fraud_status": "accept",
  "settlement_time": "2026-11-13T08:34:10Z",
  "signature_key": "sha512_hash_of_orderid_status_amount_serverkey"
}
```

> Catatan: Untuk Midtrans, field `transaction_id` di-map ke `gateway_reference` secara internal. `payment_type` Midtrans (`qris`, `bank_transfer`, `echannel`, `permata`, `cstore`, `gopay`, `shopeepay`, `ovo`, `dana`, `akulaku`, `kredivo`, `bca_klikpay`, `credit_card`) dinormalisasi ke enum internal (termasuk memetakan `va_numbers[0].bank` dan `store` pada `cstore`).

## Kode HTTP

Kode utama yang digunakan adalah `200`, `201`, `400`, `401`, `403`, `404`, `422`, `429`, `500`, dan `502`. Endpoint webhook menggunakan `401` untuk signature tidak valid dan `404` jika transaksi tidak ditemukan.

## Pemetaan kebutuhan

Katalog endpoint implementasi yang lebih rinci tersedia di [endpoint_dondu.md](./endpoint_dondu.md).
