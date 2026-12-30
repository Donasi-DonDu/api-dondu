# Daftar Endpoint API DonDu

Base URL: `/api`

Gunakan `Authorization: Bearer {token}` dengan **access token** pada endpoint bertanda **Auth**. Endpoint **Admin** juga membutuhkan role `admin`. Seluruh response mengikuti envelope `{ "meta", "data", "success" }` (jika ada paginasi, `meta.pagination` memuat `current_page`, `per_page`, `total`, `last_page`; untuk error `422`, `meta.errors` memuat detail validasi).

Login dan Google exchange mengembalikan `token`, `token_type`, `expires_at`, `refresh_token`, dan `refresh_expires_at`. Access token berlaku sesuai `SANCTUM_ACCESS_TOKEN_TTL` (default `60` menit); refresh token sesuai `SANCTUM_REFRESH_TOKEN_TTL` (default `20160` menit) dan hanya digunakan pada endpoint refresh.

**Payment Gateway:** Konfigurasi via `.env`:
- `PAYMENT_GATEWAY_DRIVER=simulated` (default MVP) atau `midtrans`
- Midtrans: `MIDTRANS_IS_PRODUCTION=false`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`
- Simulated: `PAYMENT_CALLBACK_TOKEN` untuk verifikasi webhook

---

## Auth

| Method | Endpoint | Akses |
|---|---|---|
| POST | `/auth/register/send-otp` | Publik |
| POST | `/auth/register/resend-otp` | Publik |
| POST | `/auth/register/verify-otp` | Publik |
| POST | `/auth/register` | Publik; membutuhkan `registration_token` |
| POST | `/auth/login` | Publik; mengembalikan pasangan access dan refresh token |
| POST | `/auth/refresh` | Publik; body wajib `{ "refresh_token": "..." }`, merotasi refresh token dan mengembalikan pasangan token baru |
| GET | `/auth/google/redirect` | Publik |
| GET | `/auth/google/callback` | Publik/callback Google; redirect ke frontend dengan one-time `?code=...` atau `?error=...` |
| POST | `/auth/google/exchange` | Publik; tukar one-time `code` dari callback Google. User lama: pasangan access dan refresh token beserta data user (`requires_registration: false`). User baru: `requires_registration: true`, `registration_token` (TTL 15 menit), `email`, `name`, `avatar` tanpa membuat baris `users` |
| POST | `/auth/google/complete-registration` | Publik; body `registration_token`, `name`, `phone`; membuat user baru dari payload Google dan mengembalikan `201` dengan pasangan token (`requires_registration: false`) |
| POST | `/auth/logout` | Auth; body opsional `{ "refresh_token": "..." }` untuk mencabut refresh token pasangan sesi |
| POST | `/auth/forgot-password` | Publik |
| POST | `/auth/forgot-password/resend-otp` | Publik |
| POST | `/auth/forgot-password/verify-otp` | Publik |
| POST | `/auth/reset-password` | Publik |

---

## Campaign Publik & Master Data

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/master-data` | Data master (kategori campaign dan kategori barang) |
| GET | `/item-categories` | Daftar kategori barang publik; query: `type`, `parent_id`, `only_roots`, `tree`, `search` |
| GET | `/faqs` | Daftar FAQ publik |
| GET | `/campaigns` | Daftar campaign aktif; query: `category_id`, `status`, `donation_type`, `search`, `per_page` |
| GET | `/campaigns/{id}` | Detail campaign publik (menggunakan `id`, tanpa `slug`; menyertakan `comments_count`, maks. 10 `comments` terbaru dengan maksimal 10 `replies` per komentar; gunakan endpoint replies untuk sisanya, serta `recent_donations`, `disbursements`, dan `usage_reports`) |
| GET | `/disbursements` | Daftar laporan penyaluran / transparansi publik terbaru (campaign `active`/`completed`, paginasi) |

> Catatan: Endpoint `GET /landing` telah dihapus.

---

## Profile, Upload, Bookmark, Komentar Campaign, Pesan, Notifikasi

| Method | Endpoint | Akses |
|---|---|---|
| GET | `/profile` | Auth; menyertakan `is_google_account`, `verified_identity`, dan `bank_account` (null jika belum fundraiser approved) |
| PUT | `/profile` | Auth |
| PUT | `/profile/bank-account` | Auth; ubah rekening bank utama fundraiser `approved` (`bank_name`, `bank_account_number`, `bank_account_holder`); `403` non-fundraiser, `422` jika ada withdrawal `pending` |
| DELETE | `/profile` | Auth; hapus akun permanen (soft delete). Akun manual: `password`; akun Google: `confirmation: "HAPUS"`; `422` jika ada campaign terbuka atau withdrawal `pending` |
| PUT | `/profile/password` | Auth; ubah password (`current_password`, `password`, `password_confirmation`) |
| GET | `/profile/sessions` | Auth; daftar sesi perangkat aktif user |
| DELETE | `/profile/sessions/{id}` | Auth; cabut sesi perangkat berdasarkan ID token |
| GET | `/profile/notification-preferences` | Auth; ambil preferensi notifikasi pengguna |
| PUT | `/profile/notification-preferences` | Auth; perbarui preferensi notifikasi pengguna |
| GET | `/notifications` | Auth; daftar notifikasi milik user (`unread_count` & paginasi) |
| PUT | `/notifications/read-all` | Auth; tandai seluruh notifikasi user telah dibaca |
| PUT | `/notifications/{id}/read` | Auth; tandai notifikasi telah dibaca |
| POST | `/uploads` | Auth; upload file (`type`: `poster`, `item_image`, `usage_report`, `transfer_proof`, `chat_image`, `avatar`) |
| GET | `/bookmarks` | Auth; daftar campaign aktif yang di-bookmark user (paginasi) |
| POST | `/bookmarks` | Auth; simpan bookmark campaign (`{ "campaign_id": 12 }`, idempotent) |
| DELETE | `/bookmarks/{campaignId}` | Auth; hapus bookmark campaign (idempotent) |
| GET | `/item-donations/bookmarks` | Auth; daftar donasi barang yang di-bookmark user (paginasi) |
| POST | `/item-donations/bookmarks` | Auth; simpan bookmark donasi barang (`{ "item_donation_id": 12 }`, idempotent) |
| DELETE | `/item-donations/bookmarks/{itemDonationId}` | Auth; hapus bookmark donasi barang (idempotent) |
| GET | `/campaigns/{id}/comments` | Publik; daftar komentar utama campaign berpaginasi (mendukung `is_fundraiser` & `replies`) |
| GET | `/comments/{id}/replies` | Publik; daftar balasan untuk satu komentar utama secara berpaginasi (`per_page` 1–50, default 10) |
| POST | `/campaigns/{id}/comments` | Auth; kirim komentar atau balasan (`parent_id` opsional) pada campaign aktif |
| DELETE | `/comments/{id}` | Auth; soft-delete komentar milik sendiri (atau admin) |
| GET | `/conversations` | Auth; daftar percakapan privat user; query: `filter` (`all`, `unread`, `favorite`), `per_page` (`1`–`50`, default `15`) |
| POST | `/campaigns/{campaignId}/conversations` | Auth; mulai atau buka kembali percakapan dengan fundraiser campaign (`201`) |
| POST | `/item-donations/{itemDonationId}/conversations` | Auth; mulai atau buka kembali percakapan dengan donatur barang (`201`) |
| GET | `/conversations/{id}/messages` | Auth; riwayat pesan percakapan (paginasi); query: `per_page` (`1`–`50`, default `30`) |
| POST | `/conversations/{id}/messages` | Auth; kirim pesan baru (`content` wajib, maks. `5000` karakter, sanitasi HTML) |
| PUT | `/conversations/{id}/read` | Auth; tandai seluruh pesan masuk pada percakapan telah dibaca |
| PUT | `/conversations/{id}/favorite` | Auth; ubah status favorit percakapan (`{ "favorite": true|false }`) |
| DELETE | `/conversations/{id}` | Auth; arsipkan percakapan untuk user saat ini |

> Catatan: Fitur Q&A (`/questions`) telah digantikan oleh Komentar Campaign (`/campaigns/{id}/comments` & `/comments/{id}`) dengan field `is_fundraiser` (boolean) dan `parent_id` (opsional untuk balasan).

---

## Verifikasi Penggalang Dana (Unified 7-Step KYC Flow)

Alur 7-step KYC terpadu di bawah prefix `/fundraiser-verification/*`:

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/fundraiser-verification/status` | Auth; Step 7 & Tracking Status (`application_number`, `status`, `submitted_at`, ringkasan NIK ter-mask, hasil KYC, `rejection_reason`, dan `checklist`) |
| POST | `/fundraiser-verification/send-otp` | Auth; Step 2 — kirim OTP verifikasi fundraiser ke email user |
| POST | `/fundraiser-verification/resend-otp` | Auth; Step 2 — kirim ulang OTP verifikasi fundraiser (cooldown 60 detik) |
| POST | `/fundraiser-verification/verify-otp` | Auth; Step 2 — verifikasi OTP (`otp`: 6 digit) |
| POST | `/fundraiser-verification/kyc` | Auth; Step 3–4 — automated KYC (`multipart/form-data`: `ktp_image`, `selfie_image`); wajib lolos OTP; menyimpan/memperbarui record `draft` dan mengembalikan `extracted_nik` untuk auto-fill Step 5 |
| POST | `/fundraiser-verification/submit` | Auth; Step 5–6 — lengkapi data diri (`full_name`, `nik`, `birth_place`, `birth_date`, `phone`, `ktp_address`, `gender`) & rekening bank (`bank_name`, `bank_account_number`, `bank_account_holder`, `agreed_terms`); `nik` wajib sama dengan `extracted_nik` hasil KYC (mismatch `422`), `ktp_number` tidak ditimpa dari input; mengubah `draft` → `pending` dan generate `application_number` (`PG-000001`) |

> Endpoint automated KYC menggunakan `KYC_SERVICE_URL` (`https://kyc.dondu.co-id.id`) dan `KYC_SERVICE_API_KEY`. Status duplicate memblokir application aktif dengan status `pending` atau `approved`; application `draft`, `revision_needed`, atau `rejected` dapat memperbarui KYC/mengajukan ulang.

---

## Campaign Milik User

Semua endpoint di bagian ini membutuhkan Auth dan status penggalang dana `approved`.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/my/campaigns` | Daftar campaign sendiri |
| POST | `/my/campaigns` | Buat campaign |
| GET | `/my/campaigns/{id}` | Detail campaign sendiri |
| PUT | `/my/campaigns/{id}` | Ubah campaign |
| DELETE | `/my/campaigns/{id}` | Hapus campaign |
| GET | `/my/campaigns/{id}/preview` | Preview campaign |
| POST | `/my/campaigns/{id}/submit` | Ajukan campaign untuk review |

> Catatan: Campaign saat ini hanya untuk donasi uang (`donation_type = money`). Endpoint kebutuhan barang (`/my/campaigns/{campaign}/item-requirements*`) dan lokasi penyerahan (`/my/campaigns/{campaign}/locations*`) tidak tersedia/deprecated.

---

## Donasi Uang (Mode Simulasi MVP & Midtrans Core API)

| Method | Endpoint | Akses & Keterangan |
|---|---|---|
| POST | `/money-donations` | Auth; buat transaksi donasi uang (`payment_method` dinormalisasi ke lowercase). Mendukung 18 metode di driver **Simulated** maupun **Midtrans Core API**: `qris`, `briva`, `bcava`, `bniva`, `mandiriva`, `permatava`, `cimbva`, `danamonva`, `gopay`, `shopeepay`, `ovo`, `dana`, `indomaret`, `alfamart`, `akulaku`, `kredivo`, `bca_klikpay`, `credit_card` (serta alias seperti `va_bri`/`bri_va`, `cstore_indomaret`, `klikpay`, `cc`/`card`). Minimal nominal per metode: `10000` (`bcava`, `credit_card`, `indomaret`, `bca_klikpay`), `5000` (`akulaku`), `1000` (metode lainnya). Field opsional: `card_token_id` (wajib jika `credit_card`), `customer_phone`, `callback_url`. Mengembalikan `payment_code`/`payment_url` (VA number, biller code + bill key, QR string/URL, deeplink). |
| GET | `/money-donations/history` | Auth; riwayat donasi uang user (paginasi) |
| GET | `/donations/history` | Auth; riwayat gabungan donasi uang & barang user (`type`, `status`, `search`, `per_page`, `page`) |
| GET | `/money-donations/{id}` | Auth; detail donasi uang (pemilik, fundraiser campaign, atau admin) |
| POST | `/webhooks/payment-gateway` | Webhook pembayaran. **Simulated:** header `X-Callback-Token` (cocok `PAYMENT_CALLBACK_TOKEN`). **Midtrans:** payload wajib `signature_key` (SHA-512 `order_id`+`status_code`+`gross_amount`+`server_key`). Test notification (`payment_notif_test_*`) → `200 OK` langsung. `401` signature tidak valid, `404` transaksi tidak ditemukan, `422` nominal mismatch. |

---

## Katalog P2P Donasi Barang (Marketplace)

Katalog donasi barang mandiri dari pengguna (donor) untuk penerima (donee) dengan fitur pencarian berbasis radius (geoly), draf, dan moderasi. Membutuhkan verifikasi KYC untuk memposting barang.

| Method | Endpoint | Akses & Keterangan |
|---|---|---|
| GET | `/item-donations` | Publik; daftar katalog barang `available`/`unavailable` yang sudah lolos moderasi |
| GET | `/item-donations/filters` | Publik; opsi filter katalog (kategori, kondisi, ketersediaan, lokasi) |
| GET | `/item-donations/{id}` | Publik; detail barang donasi |
| GET | `/my/item-donations` | Auth; daftar donasi barang milik user sendiri (termasuk draf/rejected) |
| POST | `/item-donations` | Auth; buat postingan donasi baru (bisa draf via `is_draft: true`) |
| PUT | `/item-donations/{id}` | Auth; perbarui data postingan (selama belum diterbitkan/dalam moderasi) |
| POST | `/item-donations/{id}/submit` | Auth; terbitkan draf/revisi ke antrean moderasi Admin |
| PATCH | `/item-donations/{id}/status` | Auth; perbarui status ketersediaan barang (`available`/`unavailable`) |
| DELETE | `/item-donations/{id}` | Auth; hapus postingan donasi barang |

---

## Fundraiser: Pencairan & Transparansi

Semua endpoint di bagian ini membutuhkan Auth dan status penggalang dana `approved`.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/fundraiser/campaigns/{id}/donations` | Monitoring progress donasi uang masuk pada campaign |
| GET | `/fundraiser/withdrawals` | Daftar pengajuan pencairan dana milik sendiri |
| POST | `/fundraiser/withdrawals` | Ajukan pencairan dana dari saldo campaign (`available_balance`) |
| GET | `/fundraiser/campaigns/{id}/usage-reports` | Daftar laporan penggunaan dana pada campaign |
| POST | `/fundraiser/campaigns/{id}/usage-reports` | Unggah laporan penggunaan dana (`money`) beserta bukti pendukung |

---

## Admin

Semua endpoint di bagian ini membutuhkan Auth dengan role `admin`.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/admin/dashboard` | Metrik platform dan antrean verifikasi |
| GET | `/admin/dashboard/chart` | Data grafik dashboard; query: `period` (`day`, `month`, `year`), `donation_type` (`all`, `money`, `item`) |
| GET | `/admin/users` | Daftar pengguna berpaginasi (filter `role`, `account_status`, `fundraiser_status`, `search`) |
| GET | `/admin/users/{id}` | Detail pengguna beserta ringkasan jumlah campaign & donasi |
| PUT | `/admin/users/{id}/status` | Ubah status akun (`active`, `inactive`, `under_review`), cabut token saat `inactive`, catat `audit_logs` |
| GET | `/admin/campaign-categories` | Daftar kategori campaign |
| POST | `/admin/campaign-categories` | Tambah kategori campaign |
| PUT | `/admin/campaign-categories/{id}` | Ubah kategori campaign |
| DELETE | `/admin/campaign-categories/{id}` | Hapus kategori campaign (`422` jika masih dipakai) |
| GET | `/admin/item-categories` | Daftar kategori barang |
| GET | `/admin/item-categories/{id}` | Detail kategori barang |
| POST | `/admin/item-categories` | Tambah kategori barang |
| PUT | `/admin/item-categories/{id}` | Ubah kategori barang |
| DELETE | `/admin/item-categories/{id}` | Hapus kategori barang (`422` jika masih dipakai) |
| GET | `/admin/item-donations` | Daftar moderasi donasi barang berpaginasi (filter `status`, `user_id`, `search`) |
| GET | `/admin/item-donations/{id}` | Detail donasi barang untuk ditinjau |
| POST | `/admin/item-donations/{id}/approve` | Setujui postingan donasi barang (`available`) |
| POST | `/admin/item-donations/{id}/reject` | Tolak postingan donasi barang (`rejected` dengan `rejection_reason`) |
| GET | `/admin/money-donations` | Daftar donasi uang berpaginasi (filter `payment_status`, `campaign_id`, `search`) |
| GET | `/admin/monitoring` | Rekap transparansi platform & ringkasan per campaign |
| GET | `/admin/payment-logs` | Daftar log webhook pembayaran (filter `webhook_status`, `transaction_code`) |
| GET | `/admin/notifications` | Daftar notifikasi sistem |
| POST | `/admin/notifications` | Kirim notifikasi (`target_role` atau `user_id`) |
| GET | `/admin/settings` | Ambil seluruh pengaturan platform (`key => value`) |
| PUT | `/admin/settings` | Perbarui pengaturan platform (`audit_logs`) |
| GET | `/admin/faqs` | Daftar FAQ (admin) |
| POST | `/admin/faqs` | Tambah FAQ |
| GET | `/admin/faqs/{id}` | Detail FAQ |
| PUT | `/admin/faqs/{id}` | Ubah FAQ |
| DELETE | `/admin/faqs/{id}` | Hapus FAQ |
| GET | `/admin/fundraiser-verifications` | Daftar pengajuan beserta hasil KYC; query: `status=pending|approved|rejected`, `per_page` |
| GET | `/admin/fundraiser-verifications/{id}` | Detail pengajuan |
| GET | `/admin/fundraiser-verifications/{id}/ktp` | Streaming file KTP dari storage privat |
| POST | `/admin/fundraiser-verifications/{id}/approve` | Setujui pengajuan |
| POST | `/admin/fundraiser-verifications/{id}/reject` | Tolak pengajuan (menerima `rejection_reason` atau `admin_notes`) |
| POST | `/admin/fundraiser-verifications/{id}/revision` | Kembalikan pengajuan untuk perbaikan |
| GET | `/admin/campaigns` | Daftar campaign untuk review; query: `status`, `per_page` |
| GET | `/admin/campaigns/{id}` | Detail campaign |
| POST | `/admin/campaigns/{id}/approve` | Setujui campaign (`admin_notes` opsional, maks. 1000 karakter) |
| POST | `/admin/campaigns/{id}/reject` | Tolak campaign (`admin_notes` wajib, min. 5 maks. 1000 karakter) |
| POST | `/admin/campaigns/{id}/revision` | Kembalikan untuk perbaikan (`admin_notes` wajib, min. 5 maks. 1000 karakter) |
| POST | `/admin/campaigns/{id}/deactivate` | Nonaktifkan campaign aktif (`admin_notes` wajib, string min. 5 maks. 1000 karakter) |
| GET | `/admin/withdrawals` | Daftar pengajuan pencairan dana (filter `status`, `campaign_id`, `per_page`) |
| PUT | `/admin/withdrawals/{id}/verify` | Verifikasi pencairan (`status`: `approved`, `processing`, `disbursed`, atau `rejected`; `transfer_reference` & `proof_transfer_url` wajib saat `disbursed`; `admin_notes` wajib min. 5 maks. 1000 karakter saat `rejected`) |

Catatan: endpoint reject/revision/deactivate campaign mewajibkan `admin_notes` (min. 5 karakter). Endpoint reject automated juga menerima `{ "rejection_reason": "Alasan penolakan" }`.

---

## Contoh Request & Response

Semua response sukses dan error memakai bentuk berikut; isi `data` menyesuaikan endpoint:

```json
{
    "meta": {
        "code": 200,
        "status": "success",
        "message": "Berhasil"
    },
    "data": {},
    "success": true
}
```

Contoh response error validasi (`422`, field `errors` di dalam `meta` hanya disertakan untuk `422`):

```json
{
    "meta": {
        "code": 422,
        "status": "error",
        "message": "Validasi gagal",
        "errors": {}
    },
    "data": null,
    "success": false
}
```

---

### Registrasi

#### `POST /register/send-otp`

Request:
```json
{ "email": "user@example.com" }
```

Respons sukses dikirim dengan `200` untuk email yang belum terdaftar, sudah terdaftar, atau sedang dalam cooldown. OTP hanya dikirim bila alamat memenuhi syarat; bentuk response tidak mengungkap status akun.

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "OTP terkirim ke email" },
    "data": { "email": "user@example.com", "otp_expires_at": "2026-12-01T10:05:00Z" },
    "success": true
}
```

#### `POST /register/resend-otp`

Request:
```json
{ "email": "user@example.com" }
```

Response: sama seperti `send-otp`.

#### `POST /register/verify-otp`

Request:
```json
{ "email": "user@example.com", "otp": "123456" }
```

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "OTP valid" },
    "data": {
        "email": "user@example.com",
        "registration_token": "abc123...",
        "expires_at": "2026-12-01T10:15:00Z"
    },
    "success": true
}
```

#### `POST /register`

Request:
```json
{
    "registration_token": "abc123...",
    "name": "Ahmad Coba",
    "phone": "+628123456789",
    "password": "password123",
    "password_confirmation": "password123",
    "terms": true
}
```

Response `201`:
```json
{
    "meta": {
        "code": 201,
        "status": "success",
        "message": "Registrasi berhasil"
    },
    "data": {
        "id": 1,
        "name": "Ahmad Coba",
        "email": "user@example.com",
        "phone": "+628123456789",
        "role": "user"
    },
    "success": true
}
```

---

### Login & Google

#### `POST /login`

Request:
```json
{ "email": "user@example.com", "password": "password123" }
```

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Login berhasil" },
    "data": {
        "id": 1,
        "name": "Ahmad Coba",
        "email": "user@example.com",
        "avatar": null,
        "role": "user",
        "fundraiser_status": "none",
        "is_fundraiser": false,
        "token": "1|abcdef...",
        "token_type": "Bearer",
        "expires_at": "2026-12-11T10:00:00.000000Z",
        "refresh_token": "2|ghijkl...",
        "refresh_expires_at": "2026-12-25T09:00:00.000000Z"
    },
    "success": true
}
```

#### `GET /auth/google/redirect`

Mengarahkan user ke halaman consent Google OAuth.

#### `GET /auth/google/callback`

Callback dari Google. Backend menerbitkan one-time exchange code dan redirect ke frontend:
- Sukses: `{FRONTEND_CALLBACK_URL}?code={one-time-google-exchange-code}`
- Gagal: `{FRONTEND_CALLBACK_URL}?error=google_authentication_failed`
- Akun nonaktif: `{FRONTEND_CALLBACK_URL}?error=account_inactive`

#### `POST /auth/google/exchange`

Menukar one-time authorization `code` dari callback Google. Jika user sudah ada (berdasarkan `google_id` atau `email`), backend login dan menautkan `google_id` bila belum terisi. Jika user belum ada, backend tidak membuat baris `users`.

Request:
```json
{
    "code": "one-time-google-exchange-code"
}
```

Response user lama (`data`): sama seperti `POST /login` ditambah `requires_registration: false`.

Response user baru `200` (`data`):
```json
{
    "requires_registration": true,
    "registration_token": "64-character-random-token",
    "email": "user@example.com",
    "name": "Nama dari Google",
    "avatar": "https://lh3.googleusercontent.com/..."
}
```

#### `POST /auth/google/complete-registration`

Request:
```json
{
    "registration_token": "64-character-random-token",
    "name": "Nama Pengguna",
    "phone": "081234567890"
}
```

Response `201` (`data`): sama seperti `POST /login` dengan `requires_registration: false`. Token berlaku 15 menit dan sekali pakai; token tidak valid atau kedaluwarsa menghasilkan `422`.

#### `POST /auth/refresh`

Merotasi refresh token yang masih valid. Endpoint ini tidak menggunakan header `Authorization`; kirim refresh token sebelumnya pada body.

Request:
```json
{ "refresh_token": "2|ghijkl..." }
```

Response `data`:
```json
{
    "token": "3|mnopqr...",
    "token_type": "Bearer",
    "expires_at": "2026-12-11T11:00:00.000000Z",
    "refresh_token": "4|stuvwx...",
    "refresh_expires_at": "2026-12-25T10:00:00.000000Z"
}
```

---

### Lupa Password

#### `POST /auth/forgot-password` & `POST /auth/forgot-password/resend-otp`

Request:
```json
{ "email": "user@example.com" }
```

Response selalu `200` dengan bentuk yang sama, termasuk untuk email yang tidak dikenal atau akun Google. OTP hanya dikirim ke akun yang dapat menggunakan reset password.

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "OTP terkirim ke email" },
    "data": null,
    "success": true
}
```

#### `POST /auth/forgot-password/verify-otp`

Request:
```json
{ "email": "user@example.com", "otp": "123456" }
```

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "OTP valid" },
    "data": { "email": "user@example.com", "reset_token": "xyz789...", "expires_at": "2026-12-01T10:15:00Z" },
    "success": true
}
```

#### `POST /auth/reset-password`

Request:
```json
{
    "email": "user@example.com",
    "reset_token": "xyz789...",
    "password": "newpassword123",
    "password_confirmation": "newpassword123"
}
```

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Kata sandi direset" },
    "data": null,
    "success": true
}
```

---

### Logout

#### `POST /logout`

Kirim access token pada header `Authorization`. Tambahkan `refresh_token` pada body bila refresh token pasangan sesi juga harus dicabut:

```json
{ "refresh_token": "4|stuvwx..." }
```

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil logout" },
    "data": null,
    "success": true
}
```

---

### Profil & Notifikasi

#### `GET /profile`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "id": 1,
        "name": "Ahmad Coba",
        "email": "user@example.com",
        "phone": "+628123456789",
        "address": "Jl. Contoh No. 1",
        "avatar": "https://example.com/storage/avatars/1/avatar.jpg",
        "role": "user",
        "fundraiser_status": "approved",
        "account_status": "active",
        "is_google_account": false,
        "verified_identity": {
            "full_name": "Ahmad Coba",
            "nik_masked": "3171********0123",
            "birth_place": "Jakarta",
            "birth_date": "1995-05-15",
            "registration_number": "PG-000001"
        },
        "bank_account": {
            "bank_name": "BCA",
            "bank_account_holder": "Ahmad Coba",
            "account_number_masked": "**** **** 7890"
        },
        "email_verified_at": "2026-01-15T10:00:00Z",
        "created_at": "2026-01-10T08:00:00Z"
    },
    "success": true
}
```

Jika user belum fundraiser `approved`, `verified_identity` dan `bank_account` bernilai `null`.

#### `PUT /profile`

Request (field opsional):
```json
{
    "name": "Ahmad Coba Baru",
    "phone": "+628123456789",
    "address": "Jl. Baru No. 2"
}
```

Response: sama seperti `GET /profile` dengan data terbaru.

#### `PUT /profile/bank-account`

Request:
```json
{
    "bank_name": "BCA",
    "bank_account_number": "1234567890",
    "bank_account_holder": "Ahmad Coba"
}
```

Response `data`:
```json
{
    "bank_account": {
        "bank_name": "BCA",
        "bank_account_holder": "Ahmad Coba",
        "account_number_masked": "**** **** 7890"
    }
}
```

Error: `403` jika user belum fundraiser `approved`; `422` jika masih ada withdrawal `pending`.

#### `DELETE /profile`

Request akun manual:
```json
{ "password": "password123" }
```

Request akun Google:
```json
{ "confirmation": "HAPUS" }
```

Response `200` (`data: null`). Error `422` jika masih ada campaign `draft`/`pending_verification`/`revision_needed`/`active` atau withdrawal `pending`.

---

#### `GET /profile/notification-preferences`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "fundraiser_status_changes": true,
        "fundraiser_revision_requests": true,
        "fundraiser_reminders": true,
        "money_donation_status": true,
        "item_donation_status": true,
        "campaign_updates": true,
        "saved_campaign_reminders": true,
        "login_activity": true,
        "account_data_changes": true,
        "bank_account_changes": true
    },
    "success": true
}
```

#### `PUT /profile/notification-preferences`

Request (partial merge, semua opsional):
```json
{
    "money_donation_status": false,
    "item_donation_status": false
}
```

Response: seluruh 10 preferensi dengan nilai terbaru.

---

#### `GET /notifications?per_page=15`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "data": [
            {
                "id": 1,
                "user_id": 1,
                "target_role": null,
                "title": "Donasi Baru Masuk",
                "message": "Anda menerima donasi uang sebesar Rp 100.000",
                "read_at": null,
                "is_read": false,
                "user": {
                    "id": 1,
                    "name": "Ahmad Coba",
                    "email": "user@example.com"
                },
                "created_at": "2026-12-01T10:00:00Z"
            }
        ],
        "meta": {
            "pagination": {
                "current_page": 1,
                "per_page": 15,
                "total": 5,
                "last_page": 1
            }
        }
    },
    "success": true
}
```

#### `PUT /notifications/1/read`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Notifikasi ditandai sudah dibaca" },
    "data": { "id": 1, "is_read": true, "read_at": "2026-12-01T12:00:00Z" },
    "success": true
}
```

---

### Master Data & Campaign Publik

#### `GET /master-data`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "campaign_categories": [
            { "id": 1, "name": "Bencana Alam", "slug": "bencana-alam", "icon": "🌊" }
        ],
        "item_categories": [
            {
                "id": 1,
                "name": "Beras",
                "slug": "beras",
                "type": "food",
                "default_unit": "kg",
                "icon": "🍚",
                "min_quantity": 1,
                "requires_expiry": true
            }
        ]
    },
    "success": true
}
```

#### `GET /campaigns?category_id=1&status=active&search=bencana&per_page=15`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "data": [
            {
                "id": 1,
                "poster_url": "https://example.com/storage/posters/1/poster.jpg",
                "title": "Bantu Korban Banjir",
                "description": "Membantu korban banjir di Jakarta",
                "category": { "id": 1, "name": "Bencana Alam", "slug": "bencana-alam", "icon": "🌊" },
                "donation_type": "money",
                "target_amount": 10000000,
                "collected_amount": 2500000,
                "progress_percentage": 25.0,
                "donor_count": 15,
                "start_date": "2026-12-01T00:00:00Z",
                "end_date": "2026-12-31T23:59:59Z",
                "days_remaining": 30,
                "is_bookmarked": false,
                "fundraiser": {
                    "id": 2,
                    "name": "Budi Santoso",
                    "verified": true
                }
            }
        ],
        "meta": {
            "pagination": {
                "current_page": 1,
                "per_page": 15,
                "total": 10,
                "last_page": 1
            }
        }
    },
    "success": true
}
```

#### `GET /campaigns/1`

Response `data` menyertakan `purpose`, `beneficiaries`, `fund_usage_plan`, `comments_count`, `comments`, `recent_donations`, `disbursements`, dan `usage_reports`. Detail publik tidak menyertakan nomor telepon fundraiser atau data rekening, referensi transfer, bukti transfer, maupun catatan admin dari pencairan.

#### `GET /disbursements?per_page=15`

Response `data`: array laporan penggunaan dana dari campaign `active`/`completed` (paginasi).

---

### Upload File

#### `POST /uploads` (`multipart/form-data`)

Request: `file` (binary), `type` (`poster`, `item_image`, `usage_report`, `transfer_proof`, `chat_image`, `avatar`)

Maksimal ukuran: `5120 KB` (5 MB) untuk seluruh tipe (`poster`, `item_image`, `usage_report`, `transfer_proof`, `chat_image`, `avatar`).

Tipe `transfer_proof` dan `chat_image` disimpan di disk privat `local` (`visibility: "private"`). Tipe lainnya disimpan di disk `public` (`visibility: "public"`). Untuk file privat, field `url` berupa temporary signed URL (berlaku 10 menit) dan akses permanen hanya melalui rute yang memeriksa otorisasi.

Response `data` (contoh `type=poster`):
```json
{
    "type": "poster",
    "path": "posters/1/abc123.jpg",
    "url": "https://example.com/storage/posters/1/abc123.jpg",
    "visibility": "public"
}
```

---

### Bookmark

#### `GET /bookmarks?per_page=15`

Response `data`: array campaign aktif yang di-bookmark (format sama seperti `GET /campaigns`).

#### `POST /bookmarks`

Request:
```json
{ "campaign_id": 5 }
```

Response:
```json
{
    "meta": { "code": 201, "status": "success", "message": "Bookmark ditambahkan" },
    "data": {
        "id": 1,
        "user_id": 1,
        "campaign_id": 5,
        "created_at": "2026-12-01T10:00:00Z"
    },
    "success": true
}
```

#### `DELETE /bookmarks/5`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Bookmark dihapus" },
    "data": null,
    "success": true
}
```

---

### Komentar Campaign

#### `GET /campaigns/1/comments?per_page=15`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "data": [
            {
                "id": 1,
                "campaign_id": 1,
                "user_id": 3,
                "parent_id": null,
                "content": "Semoga bermanfaat!",
                "is_fundraiser": false,
                "user": { "id": 3, "name": "Donatur", "avatar": "https://..." },
                "replies": [],
                "created_at": "2026-12-01T10:00:00Z"
            }
        ],
        "meta": { "pagination": { "current_page": 1, "per_page": 15, "total": 5, "last_page": 1 } }
    },
    "success": true
}
```

#### `POST /campaigns/1/comments`

Request:
```json
{ "content": "Kapan penyalurannya?", "parent_id": null }
```

Response:
```json
{
    "meta": { "code": 201, "status": "success", "message": "Komentar dikirim" },
    "data": {
        "id": 2,
        "campaign_id": 1,
        "user_id": 1,
        "parent_id": null,
        "content": "Kapan penyalurannya?",
        "is_fundraiser": false,
        "user": { "id": 1, "name": "Ahmad Coba", "avatar": "https://..." },
        "replies": [],
        "created_at": "2026-12-01T11:00:00Z"
    },
    "success": true
}
```

#### `DELETE /comments/2`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Komentar dihapus" },
    "data": null,
    "success": true
}
```

---

### Pesan / Percakapan Campaign

#### `GET /conversations?filter=all&per_page=15`

Query: `filter` (`all`, `unread`, `favorite`), `per_page` (`1`–`50`, default `15`).

Response `data`:
```json
{
    "data": [
        {
            "id": 1,
            "campaign": {
                "id": 5,
                "title": "Bantu Korban Bencana",
                "poster_url": "https://example.com/storage/campaign-posters/poster.jpg"
            },
            "participant": {
                "id": 12,
                "name": "Yayasan Peduli",
                "avatar": null,
                "is_fundraiser": true
            },
            "is_fundraiser_inbox": false,
            "last_message": {
                "id": 42,
                "sender_id": 12,
                "sender_name": "Yayasan Peduli",
                "content": "Halo, ada yang bisa kami bantu?",
                "is_mine": false,
                "read_at": null,
                "created_at": "2026-12-08T10:00:00Z"
            },
            "unread_count": 1,
            "is_favorite": false,
            "last_message_at": "2026-12-08T10:00:00Z"
        }
    ],
    "meta": {
        "pagination": { "current_page": 1, "per_page": 15, "total": 1, "last_page": 1 }
    }
}
```

#### `POST /campaigns/5/conversations`

Memulai atau membuka kembali percakapan antara donor dan fundraiser campaign (`201`). Mengembalikan objek percakapan (`ConversationResource`).

#### `GET /conversations/1/messages?per_page=30`

Query: `per_page` (`1`–`50`, default `30`). Mengembalikan daftar pesan berpaginasi (`MessageResource`).

#### `POST /conversations/1/messages`

Request:
```json
{
    "content": "Apakah posko buka hari Minggu?"
}
```

Response (`201`): objek pesan (`MessageResource`).

#### `PUT /conversations/1/read`

Menandai seluruh pesan masuk pada percakapan telah dibaca (`data: null`).

#### `PUT /conversations/1/favorite`

Request:
```json
{
    "favorite": true
}
```

Response: `200 OK` (`data: null`).

#### `DELETE /conversations/1`

Mengarsipkan percakapan untuk user saat ini (`data: null`).

---

### Fundraiser Verification (Unified 7-Step Wizard)

#### `GET /fundraiser-verification/status`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Status verifikasi penggalang berhasil diambil." },
    "data": {
        "fundraiser_status": "pending_verification",
        "application_number": "PG-000001",
        "status": "pending",
        "submitted_at": "2026-12-16T10:05:00Z",
        "rejection_reason": null,
        "admin_notes": null,
        "reviewed_at": null,
        "checklist": {
            "email_verified": true,
            "ktp_verified": true,
            "face_verified": true,
            "personal_data_completed": true,
            "bank_account_completed": true
        },
        "kyc": {
            "extracted_nik": "3171********0123",
            "face_detected_in_ktp": true,
            "face_detected_in_selfie": true,
            "face_similarity_score": "0.9200",
            "face_matched": true,
            "kyc_notes": null
        },
        "application": {
            "id": 1,
            "application_number": "PG-000001",
            "full_name": "Budi Santoso",
            "nik": "3171********0123",
            "status": "pending"
        }
    },
    "success": true
}
```

#### `POST /fundraiser-verification/send-otp`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Kode OTP verifikasi penggalang telah dikirim ke email Anda." },
    "data": { "email": "user@example.com", "otp_expires_at": "2026-12-16T10:05:00Z" },
    "success": true
}
```

#### `POST /fundraiser-verification/resend-otp` (sama seperti send-otp)

#### `POST /fundraiser-verification/verify-otp`

Request: `{ "otp": "123456" }`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Email pengajuan penggalang berhasil diverifikasi." },
    "data": null,
    "success": true
}
```

#### `POST /fundraiser-verification/kyc` (`multipart/form-data`)

Request:
```text
ktp_image: [file KTP]
selfie_image: [file selfie]
```

Response `data` (status `draft`, mengembalikan `extracted_nik` untuk auto-fill Step 5):
```json
{
    "id": 1,
    "application_number": null,
    "status": "draft",
    "extracted_nik": "3171234567890123",
    "face_detected_in_ktp": true,
    "face_detected_in_selfie": true,
    "face_similarity_score": "0.9200",
    "face_matched": true,
    "kyc_notes": null,
    "created_at": "2026-12-16T10:00:00Z"
}
```

Error KYC (response `422`):
```json
{
    "meta": {
        "code": 422,
        "status": "error",
        "message": "Validasi gagal",
        "errors": { "ktp_image": ["Wajah pada foto KTP tidak terdeteksi. Silakan foto ulang KTP dengan jelas."] }
    },
    "data": null,
    "success": false
}
```

#### `POST /fundraiser-verification/submit`

Request:
```json
{
    "full_name": "Budi Santoso",
    "nik": "3171234567890123",
    "birth_place": "Jakarta",
    "birth_date": "1995-05-15",
    "phone": "081234567890",
    "ktp_address": "Jl. Merdeka No. 10, Jakarta Pusat",
    "gender": "male",
    "bank_name": "BCA",
    "bank_account_number": "1234567890",
    "bank_account_holder": "Budi Santoso",
    "agreed_terms": true
}
```

Response `201`:
```json
{
    "meta": { "code": 201, "status": "success", "message": "Data verifikasi berhasil dikirim dan sedang ditinjau Admin." },
    "data": {
        "id": 1,
        "application_number": "PG-000001",
        "full_name": "Budi Santoso",
        "nik": "3171234567890123",
        "status": "pending",
        "submitted_at": "2026-12-16T10:05:00Z"
    },
    "success": true
}
```

---

### Campaign Milik User

#### `GET /my/campaigns?per_page=15`

Response `data`: array campaign milik user dengan relasi `category`, `user`.

#### `POST /my/campaigns`

> `donation_type` otomatis diisi `money` oleh backend (tidak perlu dikirim frontend; nilai selain `money` ditolak `422`).

Request:
```json
{
    "category_id": 1,
    "title": "Bantu Korban Bencana",
    "description": "Deskripsi campaign",
    "donation_type": "money",
    "target_amount": 10000000,
    "start_date": "2026-12-01",
    "end_date": "2026-12-31",
    "purpose": "Bantuan darurat",
    "beneficiaries": "500 keluarga",
    "fund_usage_plan": "Beras, air, obat-obatan"
}
```

Response:
```json
{
    "meta": { "code": 201, "status": "success", "message": "Campaign dibuat" },
    "data": {
        "id": 1,
        "user_id": 2,
        "category_id": 1,
        "title": "Bantu Korban Bencana",
        "description": "Deskripsi campaign",
        "poster_url": null,
        "purpose": "Bantuan darurat",
        "beneficiaries": "500 keluarga",
        "fund_usage_plan": "Beras, air, obat-obatan",
        "donation_type": "money",
        "target_amount": 10000000,
        "collected_amount": 0,
        "donor_count": 0,
        "start_date": "2026-12-01T00:00:00Z",
        "end_date": "2026-12-31T23:59:59Z",
        "status": "draft",
        "admin_notes": null,
        "reviewed_at": null,
        "category": { "id": 1, "name": "Bencana Alam", "slug": "bencana-alam", "icon": "🌊" },
        "user": { "id": 2, "name": "Budi Santoso", "email": "fundraiser@example.com" },
        "created_at": "2026-12-01T10:00:00Z",
        "updated_at": "2026-12-01T10:00:00Z"
    },
    "success": true
}
```

#### `GET /my/campaigns/1` — sama format response seperti `POST /my/campaigns`.

#### `PUT /my/campaigns/1` — request & response sama seperti `POST` dengan field yang diubah.

#### `GET /my/campaigns/1/preview` — response detail campaign untuk preview (format sama seperti detail publik tapi tanpa `is_bookmarked` dan dengan data `admin_notes`).

#### `POST /my/campaigns/1/submit`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Campaign diajukan untuk review" },
    "data": { ...campaign dengan status "pending_verification"... },
    "success": true
}
```

#### `DELETE /my/campaigns/1` — response sukses tanpa data.

---

### Donasi Uang

#### `POST /money-donations`

Request:
```json
{
    "campaign_id": 5,
    "amount": 150000,
    "payment_method": "qris",
    "card_token_id": null,
    "customer_phone": null,
    "callback_url": null,
    "is_anonymous": false,
    "message": "Semoga membantu"
}
```

> Catatan: `amount` wajib bilangan bulat rupiah dan minimal `10000`. `card_token_id` wajib diisi jika `payment_method` = `credit_card`. Pada driver `midtrans`, `payment_method` harus termasuk dalam allowlist `MIDTRANS_ENABLED_METHODS` (default semua metode terdaftar); metode di luar allowlist ditolak `422`. Gateway error mengembalikan `502`. `payment_method` dinormalisasi ke lowercase.

Response `data` (driver Simulated):
```json
{
    "id": 1,
    "transaction_code": "DONDU-20261201-000001",
    "campaign_id": 5,
    "amount": 150000.0,
    "service_fee": 0,
    "total_amount": 150000.0,
    "payment_method": "qris",
    "payment_status": "pending",
    "payment_code": "SIM-QRIS-1234567890",
    "payment_url": "https://dondu.app/payment/simulated/DONDU-20261201-000001",
    "is_anonymous": false,
    "message": "Semoga membantu",
    "paid_at": null,
    "expired_at": "2026-12-01T10:15:00Z",
    "campaign": { "id": 5, "title": "Bantu Korban Bencana" },
    "created_at": "2026-12-01T10:00:00Z"
}
```

Response `data` (driver Midtrans — contoh QRIS):
```json
{
    "id": 1,
    "transaction_code": "DONDU-20261201-000001",
    "campaign_id": 5,
    "amount": 150000.0,
    "service_fee": 0,
    "total_amount": 150000.0,
    "payment_method": "qris",
    "payment_status": "pending",
    "payment_code": "QRIS_STRING_FROM_MIDTRANS",
    "payment_url": "https://app.sandbox.midtrans.com/snap/v3/redirection/...",
    "is_anonymous": false,
    "message": "Semoga membantu",
    "paid_at": null,
    "expired_at": "2026-12-01T10:15:00Z",
    "campaign": { "id": 5, "title": "Bantu Korban Bencana" },
    "created_at": "2026-12-01T10:00:00Z"
}
```

#### `GET /money-donations/history?per_page=15`

Query parameters: `type` (`money`), `status` (`pending`, `paid`, `failed`, `expired`), `search`, `per_page`, `page`.

Response `data`: array donasi uang milik user (format sama seperti `MoneyDonationResource`).

#### `GET /donations/history?type=money&status=paid&search=banjir&per_page=15&page=1`

Query parameters: `type` (`money`, `item`), `status`, `search`, `per_page`, `page`.

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "data": [
            {
                "id": 1,
                "type": "money",
                "reference_code": "DONDU-20261201-000001",
                "campaign_id": 5,
                "amount": 150000.0,
                "method": "qris",
                "status": "paid",
                "paid_at": "2026-12-01T10:05:00Z",
                "campaign": { "id": 5, "title": "Bantu Korban Bencana" },
                "created_at": "2026-12-01T10:00:00Z"
            },
            {
                "id": 1,
                "type": "item",
                "reference_code": "DND-26-000001",
                "campaign_id": 5,
                "amount": 50,
                "method": "beras",
                "status": "received",
                "paid_at": "2026-12-01T12:00:00Z",
                "campaign": { "id": 5, "title": "Bantu Korban Bencana" },
                "created_at": "2026-12-01T11:00:00Z"
            }
        ],
        "meta": { "pagination": { "current_page": 1, "per_page": 15, "total": 2, "last_page": 1 } }
    },
    "success": true
}
```

#### `GET /money-donations/1` — detail donasi uang (pemilik, fundraiser campaign, atau admin).

---

### Webhook Pembayaran

#### `POST /webhooks/payment-gateway`

**Simulated Driver** (Header `X-Callback-Token: <PAYMENT_CALLBACK_TOKEN>`):
```json
{
    "transaction_code": "DONDU-20261201-000001",
    "gateway_reference": "SIM-9981726354",
    "transaction_status": "settlement",
    "gross_amount": 150000,
    "payment_type": "qris",
    "settlement_time": "2026-12-01T10:05:00Z"
}
```

**Midtrans Core API Driver** (payload dengan `signature_key`):
```json
{
    "transaction_code": "DONDU-20261201-000001",
    "transaction_id": "MID-123456789",
    "transaction_status": "settlement",
    "gross_amount": "150000.00",
    "payment_type": "qris",
    "fraud_status": "accept",
    "settlement_time": "2026-12-01T10:05:00Z",
    "signature_key": "sha512_hash_of_orderid_status_amount_serverkey"
}
```

Response sukses:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Webhook processed" },
    "data": null,
    "success": true
}
```

Error responses:
- `401`: Signature tidak valid / token tidak cocok
- `404`: Transaksi tidak ditemukan
- `422`: Nominal mismatch
- Test notification (`transaction_code` berawalan `payment_notif_test_`) → `200 OK` langsung

---

### Katalog P2P Donasi Barang

#### `GET /item-donations?per_page=15`

Daftar barang publik (status `available`/`unavailable`). Mendukung filter `latitude`, `longitude`, `radius_km`, dan `sort=nearest`.

#### `POST /item-donations`

Request:
```json
{
    "item_category_id": 1,
    "title": "Meja Belajar Kayu",
    "description": "Kondisi masih bagus 90%",
    "condition": "good_used",
    "quantity": 1,
    "unit": "pcs",
    "pickup_city": "Malang",
    "pickup_district": "Lowokwaru",
    "meetup_preferences": ["public_meetup"],
    "is_draft": false
}
```

#### `POST /item-donations/{id}/submit`

Menerbitkan draf postingan ke antrean moderasi.

#### `PATCH /item-donations/{id}/status`

Request:
```json
{ "status": "unavailable" }
```

---

### Fundraiser: Pencairan & Transparansi

#### `GET /fundraiser/campaigns/{id}/donations`

Monitoring donasi uang masuk pada campaign.

#### `GET /fundraiser/withdrawals`

Daftar pengajuan pencairan dana milik sendiri.

#### `POST /fundraiser/withdrawals`

Request:
```json
{
    "campaign_id": 1,
    "amount": 5000000,
    "bank_name": "BCA",
    "bank_account_number": "1234567890",
    "bank_account_name": "Budi Santoso",
    "purpose_note": "Beli beras dan air mineral"
}
```

#### `GET /fundraiser/campaigns/{id}/usage-reports`

Daftar laporan penggunaan dana pada campaign.

#### `POST /fundraiser/campaigns/{id}/usage-reports`

Request (type=money):
```json
{
    "report_type": "money",
    "amount_used": 3000000,
    "description": "Beli beras 100kg",
    "receipt_image": [file bukti]
}
```

---

## Admin Endpoints

### Dashboard & Users

#### `GET /admin/dashboard`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "users": { "total": 100, "active": 90, "inactive": 10 },
        "fundraisers": { "pending": 5, "approved": 20, "rejected": 2 },
        "campaigns": { "draft": 10, "pending_verification": 3, "active": 15, "completed": 5 },
        "donations": { "money_total": 50000000, "item_total_quantity": 1000 },
        "withdrawals": { "pending": 2, "disbursed": 10, "rejected": 1 }
    },
    "success": true
}
```

#### `GET /admin/users?role=user&account_status=active&per_page=15`

Response `data`: array user dengan `campaigns_count`, `donations_count`.

#### `GET /admin/users/1` — detail user + summary.

#### `PUT /admin/users/1/status`

Request:
```json
{ "status": "inactive" }
```

---

### Master Data (Admin)

#### `GET /admin/campaign-categories` — daftar kategori campaign.

#### `POST /admin/campaign-categories`

Request:
```json
{ "name": "Pendidikan", "slug": "pendidikan", "icon": "📚" }
```

#### `PUT /admin/campaign-categories/1` — update.

#### `DELETE /admin/campaign-categories/1` — hapus (422 jika masih dipakai).

#### `GET /admin/item-categories` — daftar kategori barang.

#### `POST /admin/item-categories`

Request:
```json
{ "name": "Sembako", "type": "food", "unit": "kg", "icon": "🍚" }
```

#### `PUT /admin/item-categories/1` — update.

#### `DELETE /admin/item-categories/1` — hapus (422 jika masih dipakai).

---

### FAQ Management (Admin)

#### `GET /admin/faqs?per_page=15` — daftar FAQ publik.

#### `POST /admin/faqs`

Request:
```json
{
    "question": "Bagaimama cara berdonasi?",
    "answer": "Anda dapat berdonasi melalui..."
}
```

#### `GET /admin/faqs/1` — detail FAQ.

#### `PUT /admin/faqs/1` — update FAQ.

#### `DELETE /admin/faqs/1` — hapus FAQ.

---

### Monitoring & Logs

#### `GET /admin/money-donations?payment_status=paid&per_page=15` — monitoring donasi uang.

#### `GET /admin/item-donations?status=available&per_page=15` — monitoring donasi barang (filter `status` dapat `pending_moderation`, `available`, `unavailable`, `rejected`).

#### `GET /admin/monitoring` — rekap transparansi platform.

#### `GET /admin/payment-logs?webhook_status=success&per_page=15` — log webhook pembayaran.

---

### Notifikasi & Settings

#### `GET /admin/notifications?per_page=15` — daftar notifikasi sistem.

#### `POST /admin/notifications`

Request (broadcast ke role):
```json
{
    "target_role": "user",
    "title": "Pelayanan Baru",
    "message": "DonDu meluncurkan fitur baru..."
}
```

Request (target user spesifik):
```json
{
    "user_id": 5,
    "title": "Pemberitahuan Khusus",
    "message": "Untuk Anda..."
}
```

#### `GET /admin/settings` — seluruh pengaturan platform (`key => value`).

#### `PUT /admin/settings`

Request:
```json
{
    "platform_name": "DonDu",
    "platform_fee_percent": "0",
    "maintenance_mode": "false"
}
```

---

### Fundraiser Verification (Admin)

#### `GET /admin/fundraiser-verifications?status=pending&per_page=15` — antrean verifikasi.

#### `GET /admin/fundraiser-verifications/1` — detail pengajuan + hasil KYC.

#### `GET /admin/fundraiser-verifications/1/ktp` — streaming file KTP dari storage privat.

#### `POST /admin/fundraiser-verifications/1/approve`

Request (opsional):
```json
{ "admin_notes": "Data valid, disetujui" }
```

#### `POST /admin/fundraiser-verifications/1/reject`

Request:
```json
{ "admin_notes": "NIK tidak valid", "rejection_reason": "Foto KTP tidak jelas" }
```

#### `POST /admin/fundraiser-verifications/1/revision`

Request:
```json
{ "admin_notes": "Perbaiki foto selfie" }
```

---

### Campaign Review (Admin)

#### `GET /admin/campaigns?status=pending_verification&per_page=15` — antrean review.

#### `GET /admin/campaigns/1` — detail campaign.

#### `POST /admin/campaigns/1/approve` — setujui (`admin_notes` opsional, maks. 1000 karakter).

#### `POST /admin/campaigns/1/reject` — tolak (`admin_notes` wajib, min. 5 maks. 1000 karakter).

#### `POST /admin/campaigns/1/revision` — revisi (`admin_notes` wajib, min. 5 maks. 1000 karakter).

#### `POST /admin/campaigns/1/deactivate`

Body: `admin_notes` wajib diisi, string minimal 5 karakter dan maksimal 1000 karakter.

Request:
```json
{
    "admin_notes": "Campaign melanggar aturan platform (provokasi)."
}
```

Response `200`:
```json
{
    "meta": {
        "code": 200,
        "status": "success",
        "message": "Campaign berhasil dinonaktifkan."
    },
    "data": {
        "id": 1,
        "status": "deactivated",
        "admin_notes": "Campaign melanggar aturan platform (provokasi).",
        "reviewed_at": "2026-12-21T10:00:00Z"
    },
    "success": true
}
```

---

### Withdrawal Review (Admin)

#### `GET /admin/withdrawals?status=pending&per_page=15` — antrean pencairan.

#### `PUT /admin/withdrawals/1/verify`

Request (disbursed):
```json
{
    "status": "disbursed",
    "transfer_reference": "TRF-20261201-001",
    "proof_transfer_url": "transfer-proofs/1/bukti-transfer.jpg"
}
```

Request (rejected):
```json
{
    "status": "rejected",
    "admin_notes": "Saldo tidak mencukupi"
}
```

> `status` yang diterima: `approved`, `processing`, `disbursed`, atau `rejected`. `transfer_reference` dan `proof_transfer_url` wajib saat `status = disbursed`. `admin_notes` wajib (min. 5, maks. 1000 karakter) saat `status = rejected`.

---

### Konfigurasi Payment Gateway

| Variabel `.env` | Deskripsi |
|---|---|
| `PAYMENT_GATEWAY_DRIVER` | `simulated` (default) atau `midtrans` |
| `MIDTRANS_IS_PRODUCTION` | `true` untuk production, `false` untuk sandbox |
| `MIDTRANS_SERVER_KEY` | Server Key dari Midtrans Dashboard |
| `MIDTRANS_CLIENT_KEY` | Client Key dari Midtrans Dashboard |
| `PAYMENT_CALLBACK_TOKEN` | Token rahasia untuk verifikasi webhook simulated driver |
| `MIDTRANS_ENABLED_METHODS` | Allowlist metode Midtrans dipisah koma (default seluruh metode terdaftar) |
| `TRUSTED_PROXIES` | Daftar IP/CIDR proxy tepercaya dipisah koma (default kosong) |

---

### Metode Pembayaran per Driver

| Metode | Simulated | Midtrans Core API | Keterangan Midtrans |
|---|---|---|---|
| `qris` | ✓ | ✓ | QRIS unified |
| `briva` | ✓ | ✓ | Bank Transfer (BRI VA) |
| `bcava` | ✓ | ✓ | Bank Transfer (BCA VA) |
| `bniva` | ✓ | ✓ | Bank Transfer (BNI VA) |
| `mandiriva` | ✓ | ✓ | eChannel (Mandiri Bill Payment) |
| `permatava` | ✓ | ✓ | Bank Transfer (Permata VA) |
| `cimbva` | ✓ | ✓ | Bank Transfer (CIMB VA) |
| `danamonva` | ✓ | ✓ | Bank Transfer (Danamon VA) |
| `gopay` | ✓ | ✓ | GoPay QR + deeplink |
| `shopeepay` | ✓ | ✓ | ShopeePay QR + deeplink |
| `ovo` | ✓ | ✓ | OVO |
| `dana` | ✓ | ✓ | DANA |
| `credit_card` | ✓ | ✓ | Credit Card (`card_token_id` wajib) |
| `indomaret` | ✓ | ✓ | Convenience Store (Indomaret) |
| `alfamart` | ✓ | ✓ | Convenience Store (Alfamart) |
| `kredivo` | ✓ | ✓ | Kredivo |
| `bca_klikpay` | ✓ | ✓ | BCA KlikPay |
| `va_bri` / `bri_va` | ✓ | ✓ | Alias untuk `briva` |
| `va_bca` / `bca_va` | ✓ | ✓ | Alias untuk `bcava` |
| `cstore_indomaret` | ✓ | ✓ | Alias untuk `indomaret` |
| `klikpay` | ✓ | ✓ | Alias untuk `bca_klikpay` |
| `cc` / `card` | ✓ | ✓ | Alias untuk `credit_card` |

> **Catatan:** Beberapa metode memiliki alias untuk kemudahan penggunaan.

---

### Konfigurasi Automated KYC

```env
KYC_SERVICE_API_KEY=
KYC_SERVICE_URL=https://kyc.dondu.co-id.id/
```

---

### Status Enum (English `snake_case`)

| Domain | Nilai |
|---|---|
| Account status | `active`, `inactive`, `under_review` |
| Fundraiser status | `none`, `draft`, `pending`, `pending_verification`, `revision_needed`, `approved`, `rejected` |
| Campaign status | `draft`, `pending_verification`, `revision_needed`, `active`, `completed`, `deactivated`, `rejected` |
| Donation type | `money` (campaign hanya mendukung donasi uang) |
| Item category type | `food`, `goods` |
| Item condition | `new`, `good_used`, `sealed` |
| Item availability | `single_item`, `in_stock` |
| Money donation | `pending`, `paid`, `failed`, `expired` |
| Item donation | `draft`, `pending_moderation`, `available`, `unavailable`, `rejected` |
| Withdrawal | `pending`, `approved`, `processing`, `disbursed`, `rejected` |
| Usage report type | `money` |

---

### Kode HTTP

Kode utama yang digunakan adalah `200`, `201`, `400`, `401`, `403`, `404`, `422`, `429`, `502`, dan `500`. Endpoint webhook menggunakan `401` untuk signature tidak valid dan `404` jika transaksi tidak ditemukan.
