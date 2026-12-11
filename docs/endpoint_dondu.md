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
| POST | `/register/send-otp` | Publik |
| POST | `/register/resend-otp` | Publik |
| POST | `/register/verify-otp` | Publik |
| POST | `/register` | Publik; membutuhkan `registration_token` |
| POST | `/login` | Publik; mengembalikan pasangan access dan refresh token |
| POST | `/auth/refresh` | Publik; body wajib `{ "refresh_token": "..." }`, merotasi refresh token dan mengembalikan pasangan token baru |
| GET | `/auth/google/redirect` | Publik |
| GET | `/auth/google/callback` | Publik/callback Google; redirect ke frontend dengan one-time `?code=...` atau `?error=...` |
| POST | `/auth/google/exchange` | Publik; tukar one-time `code` dari callback Google menjadi pasangan access dan refresh token beserta data user |
| POST | `/logout` | Auth; body opsional `{ "refresh_token": "..." }` untuk mencabut refresh token pasangan sesi |
| POST | `/forgot-password` | Publik |
| POST | `/forgot-password/resend-otp` | Publik |
| POST | `/forgot-password/verify-otp` | Publik |
| POST | `/reset-password` | Publik |

---

## Campaign Publik & Master Data

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/master-data` | Data master kategori campaign, kategori barang beserta aturan donasi, tipe obat, dan lokasi posko aktif |
| GET | `/faqs` | Daftar FAQ publik |
| GET | `/campaigns` | Daftar campaign aktif; query: `category_id`, `status`, `donation_type`, `search`, `per_page` |
| GET | `/campaigns/{id}` | Detail campaign publik (menggunakan `id`, tanpa `slug`; menyertakan `comments_count`, maks. 10 `comments` terbaru beserta `replies`, `recent_donations`, `disbursements`, dan `usage_reports`) |
| GET | `/disbursements` | Daftar laporan penyaluran / transparansi publik terbaru (campaign `active`/`completed`, paginasi) |

> Catatan: Endpoint `GET /landing` telah dihapus.

---

## Profile, Upload, Bookmark, Komentar Campaign, Pesan, Notifikasi

| Method | Endpoint | Akses |
|---|---|---|
| GET | `/profile` | Auth |
| PUT | `/profile` | Auth |
| GET | `/profile/notification-preferences` | Auth; ambil preferensi notifikasi pengguna |
| PUT | `/profile/notification-preferences` | Auth; perbarui preferensi notifikasi pengguna |
| GET | `/notifications` | Auth; daftar notifikasi milik user (`unread_count` & paginasi) |
| PUT | `/notifications/{id}/read` | Auth; tandai notifikasi telah dibaca |
| POST | `/uploads` | Auth; upload file (`type`: `ktp` privat `url: null`, serta `poster`, `item_image`, `avatar`, `usage_report`, `transfer_proof` publik) |
| GET | `/bookmarks` | Auth; daftar campaign aktif yang di-bookmark user (paginasi) |
| POST | `/bookmarks` | Auth; simpan bookmark campaign (`{ "campaign_id": 12 }`, idempotent) |
| DELETE | `/bookmarks/{campaignId}` | Auth; hapus bookmark campaign (idempotent) |
| GET | `/campaigns/{id}/comments` | Publik; daftar komentar utama campaign berpaginasi (mendukung `is_fundraiser` & `replies`) |
| POST | `/campaigns/{id}/comments` | Auth; kirim komentar atau balasan (`parent_id` opsional) pada campaign aktif |
| DELETE | `/comments/{id}` | Auth; soft-delete komentar milik sendiri (atau admin) |
| GET | `/conversations` | Auth; daftar percakapan privat user; query: `filter` (`all`, `unread`, `favorite`), `per_page` (`1`–`50`, default `15`) |
| POST | `/campaigns/{campaignId}/conversations` | Auth; mulai atau buka kembali percakapan dengan fundraiser campaign (`201`) |
| GET | `/conversations/{id}/messages` | Auth; riwayat pesan percakapan (paginasi); query: `per_page` (`1`–`50`, default `30`) |
| POST | `/conversations/{id}/messages` | Auth; kirim pesan baru (`content` wajib, maks. `5000` karakter, sanitasi HTML) |
| PUT | `/conversations/{id}/read` | Auth; tandai seluruh pesan masuk pada percakapan telah dibaca |
| PUT | `/conversations/{id}/favorite` | Auth; ubah status favorit percakapan (`{ "favorite": true|false }`) |
| DELETE | `/conversations/{id}` | Auth; arsipkan percakapan untuk user saat ini |

> Catatan: Fitur Q&A (`/questions`) telah digantikan oleh Komentar Campaign (`/campaigns/{id}/comments` & `/comments/{id}`) dengan field `is_fundraiser` (boolean) dan `parent_id` (opsional untuk balasan).

---

## Verifikasi Penggalang Dana

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/fundraiser-verifications` | Auth; submit automated KYC dengan `multipart/form-data`: `full_name`, `ktp_image`, `selfie_image` (NIK diambil otomatis dari hasil OCR KTP `extracted_nik`). Service KYC dipanggil sebelum application disimpan. Jika wajah tidak terdeteksi/tidak cocok, response `422` dan tidak ada application `pending` yang dibuat. |
| GET | `/fundraiser-verifications/me` | Auth; status dan hasil KYC pengajuan terakhir user |
| GET | `/fundraiser-verification/status` | Auth; status pengajuan sendiri |
| POST | `/fundraiser-verification/send-otp` | Auth; kirim OTP verifikasi fundraiser ke email user |
| POST | `/fundraiser-verification/resend-otp` | Auth; kirim ulang OTP verifikasi fundraiser |
| POST | `/fundraiser-verification/verify-otp` | Auth; verifikasi OTP (`otp`: 6 digit) |
| POST | `/fundraiser-verification` | Auth; ajukan verifikasi KYC (mengirim path KTP privat hasil `POST /uploads`) |

> Endpoint automated KYC menggunakan `KYC_SERVICE_URL` dan `KYC_SERVICE_API_KEY`. Status duplicate hanya memblokir application aktif dengan status `pending` atau `approved`; application `rejected`, legacy `pending_verification`, atau soft-deleted dapat mengajukan ulang.

---

## Campaign Milik User

Semua endpoint di bagian ini membutuhkan Auth dan status penggalang dana `approved`.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/my-campaigns` | Daftar campaign sendiri |
| POST | `/my-campaigns` | Buat campaign |
| GET | `/my-campaigns/{id}` | Detail campaign sendiri |
| PUT | `/my-campaigns/{id}` | Ubah campaign |
| DELETE | `/my-campaigns/{id}` | Hapus campaign |
| GET | `/my-campaigns/{id}/preview` | Preview campaign |
| POST | `/my-campaigns/{id}/submit` | Ajukan campaign untuk review |

### Kebutuhan Barang (`campaign_item_requirements`)

Hanya untuk campaign milik user berstatus `draft`/`revision_needed` dengan `donation_type` `item`/`both`. Route memakai `scopeBindings` (requirement harus milik campaign pada URL, jika tidak 404).

| Method | Endpoint |
|---|---|
| GET | `/my-campaigns/{campaign}/item-requirements` |
| POST | `/my-campaigns/{campaign}/item-requirements` |
| PUT | `/my-campaigns/{campaign}/item-requirements/sync` |
| GET | `/my-campaigns/{campaign}/item-requirements/{requirement}` |
| PUT | `/my-campaigns/{campaign}/item-requirements/{requirement}` |
| DELETE | `/my-campaigns/{campaign}/item-requirements/{requirement}` |

### Lokasi Penyerahan Barang (pivot `campaign_locations`)

`POST` menerima posko master (`{ "location_id": 1 }`) atau lokasi kustom (`name`, `address`, `city`, `latitude`, `longitude`, `pic_name`, `pic_phone`, `operational_hours`). Posko master tidak dapat diubah (`PUT` → 403) dan `DELETE` hanya melepas relasi pivot; lokasi kustom ikut di-soft-delete.

| Method | Endpoint |
|---|---|
| GET | `/my-campaigns/{campaign}/locations` |
| POST | `/my-campaigns/{campaign}/locations` |
| GET | `/my-campaigns/{campaign}/locations/{location}` |
| PUT | `/my-campaigns/{campaign}/locations/{location}` |
| DELETE | `/my-campaigns/{campaign}/locations/{location}` |

> Catatan: rute alokasi lama fundraiser (`/locations/{locationId}/allocations*`) dan `/items*` telah dihapus. Alokasi barang dibuat oleh pendonasi saat membuat donasi barang.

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

## Donasi Barang (Pendonasi & Fundraiser)

| Method | Endpoint | Akses & Keterangan |
|---|---|---|
| POST | `/item-donations` | Auth; buat donasi barang berdasarkan `requirement_id` & `location_id` |
| GET | `/item-donations/history` | Auth; riwayat donasi barang user |
| GET | `/item-donations/{id}` | Auth; detail donasi barang (pemilik, fundraiser campaign, atau admin) |
| PATCH | `/item-donations/{id}/cancel` | Auth; batalkan donasi barang saat `scheduled`/`waiting_delivery` |
| GET | `/fundraiser/campaigns/{id}/donations` | Auth (Fundraiser pemilik); monitoring progress & alokasi barang masuk |
| PUT | `/fundraiser/item-allocations/{id}/receive` | Auth (Fundraiser pemilik); konfirmasi penerimaan barang |
| PUT | `/fundraiser/item-allocations/{id}/status` | Auth (Fundraiser pemilik); transisi berurutan `received` → `in_distribution` → `distributed` |
| GET | `/fundraiser/withdrawals` | Auth (Fundraiser); daftar pengajuan pencairan dana milik sendiri |
| POST | `/fundraiser/withdrawals` | Auth (Fundraiser pemilik); ajukan pencairan dana (`available_balance` atomik) |
| GET | `/fundraiser/campaigns/{id}/usage-reports` | Auth (Fundraiser pemilik); daftar laporan penggunaan dana & barang |
| POST | `/fundraiser/campaigns/{id}/usage-reports` | Auth (Fundraiser pemilik); unggah laporan penggunaan dana (`money`) atau barang (`item`) beserta bukti pendukung |

---

## Admin

Semua endpoint di bagian ini membutuhkan Auth dengan role `admin`.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/admin/dashboard` | Metrik platform dan antrean verifikasi |
| GET | `/admin/users` | Daftar pengguna berpaginasi (filter `role`, `account_status`, `fundraiser_status`, `search`) |
| GET | `/admin/users/{id}` | Detail pengguna beserta ringkasan jumlah campaign & donasi |
| PUT | `/admin/users/{id}/status` | Ubah status akun (`active`, `inactive`, `under_review`), cabut token saat `inactive`, catat `audit_logs` |
| GET | `/admin/campaign-categories` | Daftar kategori campaign |
| POST | `/admin/campaign-categories` | Tambah kategori campaign |
| PUT | `/admin/campaign-categories/{id}` | Ubah kategori campaign |
| DELETE | `/admin/campaign-categories/{id}` | Hapus kategori campaign (`422` jika masih dipakai) |
| GET | `/admin/item-categories` | Daftar kategori barang |
| POST | `/admin/item-categories` | Tambah kategori barang |
| PUT | `/admin/item-categories/{id}` | Ubah kategori barang |
| DELETE | `/admin/item-categories/{id}` | Hapus kategori barang (`422` jika masih dipakai) |
| GET | `/admin/locations` | Daftar posko master (`campaign_id IS NULL`) |
| POST | `/admin/locations` | Tambah posko master |
| PUT | `/admin/locations/{id}` | Ubah posko master |
| DELETE | `/admin/locations/{id}` | Hapus posko master (`422` jika masih dipakai) |
| GET | `/admin/item-donations` | Daftar donasi barang berpaginasi (filter `status`, `campaign_id`, `search`) |
| GET | `/admin/money-donations` | Daftar donasi uang berpaginasi (filter `payment_status`, `campaign_id`, `search`) |
| GET | `/admin/monitoring` | Rekap transparansi platform & ringkasan per campaign |
| GET | `/admin/payment-logs` | Daftar log webhook pembayaran (filter `webhook_status`, `transaction_code`) |
| GET | `/admin/notifications` | Daftar notifikasi sistem |
| POST | `/admin/notifications` | Kirim notifikasi (`target_role` atau `user_id`) |
| GET | `/admin/settings` | Ambil seluruh pengaturan platform (`key => value`) |
| PUT | `/admin/settings` | Perbarui pengaturan platform (`audit_logs`) |
| GET | `/admin/fundraiser-verifications` | Daftar pengajuan beserta hasil KYC; query: `status=pending|approved|rejected`, `per_page` |
| GET | `/admin/fundraiser-verifications/{id}` | Detail pengajuan |
| GET | `/admin/fundraiser-verifications/{id}/ktp` | Streaming file KTP dari storage privat |
| POST | `/admin/fundraiser-verifications/{id}/approve` | Setujui pengajuan |
| POST | `/admin/fundraiser-verifications/{id}/reject` | Tolak pengajuan |
| POST | `/admin/fundraiser-verifications/{id}/reject-automated` | Tolak pengajuan automated KYC (menerima `rejection_reason` atau `admin_notes`) |
| POST | `/admin/fundraiser-verifications/{id}/revision` | Kembalikan pengajuan untuk perbaikan |
| GET | `/admin/campaigns` | Daftar campaign untuk review; query: `status`, `per_page` |
| GET | `/admin/campaigns/{id}` | Detail campaign |
| POST | `/admin/campaigns/{id}/approve` | Setujui campaign |
| POST | `/admin/campaigns/{id}/reject` | Tolak campaign |
| POST | `/admin/campaigns/{id}/revision` | Kembalikan untuk perbaikan |
| GET | `/admin/withdrawals` | Daftar pengajuan pencairan dana (filter `status`, `campaign_id`, `per_page`) |
| PUT | `/admin/withdrawals/{id}/verify` | Verifikasi pencairan (`disbursed` dengan bukti transfer & referensi, atau `rejected` dengan `admin_notes`) |

Catatan: endpoint review admin menerima body opsional `{ "admin_notes": "Catatan review" }`. Endpoint reject automated juga menerima `{ "rejection_reason": "Alasan penolakan" }`.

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

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "OTP terkirim ke email" },
    "data": null,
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

Menukar one-time authorization `code` dari callback Google menjadi pasangan access dan refresh token beserta data user.

Request:
```json
{
    "code": "one-time-google-exchange-code"
}
```

Response `data`: sama seperti `POST /login` (data user dan pasangan token).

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

#### `POST /forgot-password` & `POST /forgot-password/resend-otp`

Request:
```json
{ "email": "user@example.com" }
```

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "OTP terkirim ke email" },
    "data": null,
    "success": true
}
```

#### `POST /forgot-password/verify-otp`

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

#### `POST /reset-password`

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
        "email_verified_at": "2026-01-15T10:00:00Z",
        "created_at": "2026-01-10T08:00:00Z"
    },
    "success": true
}
```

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
                "description": "Beras layak konsumsi dalam kemasan utuh",
                "examples": "Beras medium atau premium",
                "type": "food",
                "unit": "kg",
                "default_unit": "kg",
                "min_quantity": 1,
                "guidelines": ["Kemasan bersih dan utuh"],
                "allowed_conditions": ["new", "sealed"],
                "requires_expiry": true,
                "min_expiry_days": 30,
                "requires_medicine_type": false,
                "icon": "🍚"
            }
        ],
        "medicine_types": [
            { "value": "otc", "label": "Obat Bebas" },
            { "value": "limited_otc", "label": "Obat Bebas Terbatas" },
            { "value": "vitamin_supplement", "label": "Vitamin & Suplemen" },
            { "value": "first_aid", "label": "P3K & Perlengkapan Medis Ringan" }
        ],
        "locations": [
            {
                "id": 1,
                "name": "Posko Utama",
                "address": "Jl. Posko No. 1",
                "city": "Jakarta",
                "latitude": -6.2088,
                "longitude": 106.8456,
                "pic_name": "Budi",
                "pic_phone": "+628123456789",
                "operational_hours": "Senin-Sabtu 08:00-17:00",
                "is_active": true
            }
        ],
        "cities": ["Jakarta", "Bandung", "Surabaya"]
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
                "donation_type": "both",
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

Response `data` (detail lengkap, menyertakan `purpose`, `beneficiaries`, `fund_usage_plan`, `item_requirements`, `dropoff_locations`, `comments_count`, `comments`, `recent_donations`, `disbursements`, `usage_reports`).

#### `GET /disbursements?per_page=15`

Response `data`: array laporan penggunaan dana & barang dari campaign `active`/`completed` (paginasi).

---

### Upload File

#### `POST /uploads` (`multipart/form-data`)

Request: `file` (binary), `type` (`ktp`, `poster`, `item_image`, `avatar`, `usage_report`, `transfer_proof`)

Maksimal ukuran: `5120 KB` (5 MB) untuk seluruh tipe (`ktp`, `poster`, `item_image`, `avatar`, `usage_report`, `transfer_proof`).

Response `data` (contoh `type=poster`):
```json
{
    "type": "poster",
    "path": "posters/1/abc123.jpg",
    "url": "https://example.com/storage/posters/1/abc123.jpg",
    "visibility": "public"
}
```

Response `data` (contoh `type=ktp`):
```json
{
    "type": "ktp",
    "path": "ktp/1/ktp.jpg",
    "url": null,
    "visibility": "private"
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

### Fundraiser Verification (OTP Legacy)

#### `GET /fundraiser-verification/status`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "fundraiser_status": "none",
        "application": null
    },
    "success": true
}
```

#### `POST /fundraiser-verification/send-otp`

Request: `{ "email": "user@example.com" }`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "OTP terkirim ke email" },
    "data": null,
    "success": true
}
```

#### `POST /fundraiser-verification/resend-otp` (sama seperti send-otp)

#### `POST /fundraiser-verification/verify-otp`

Request: `{ "email": "user@example.com", "otp": "123456" }`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "OTP valid" },
    "data": { "email": "user@example.com", "verification_token": "...", "expires_at": "..." },
    "success": true
}
```

#### `POST /fundraiser-verification`

Request:
```json
{
    "ktp_number": "3171234567890123",
    "ktp_image_url": "ktp/1/ktp.jpg",
    "agreed_terms": true
}
```

Response:
```json
{
    "meta": { "code": 201, "status": "success", "message": "Pengajuan verifikasi dikirim" },
    "data": {
        "id": 1,
        "full_name": "Budi Santoso",
        "nik": "3171234567890123",
        "status": "pending_verification",
        "extracted_nik": null,
        "face_detected_in_ktp": null,
        "face_detected_in_selfie": null,
        "face_similarity_score": null,
        "face_matched": null,
        "kyc_notes": null,
        "rejection_reason": null,
        "reviewed_at": null,
        "created_at": "2026-12-01T10:00:00Z"
    },
    "success": true
}
```

---

### Fundraiser Verification (Automated KYC)

#### `POST /fundraiser-verifications` (`multipart/form-data`)

Request:
```text
full_name: Budi Santoso
ktp_image: [file KTP]
selfie_image: [file selfie]
```
*(NIK tidak diinput manual — `nik` dan `ktp_number` diisi otomatis dari `extracted_nik` hasil OCR KTP).*

Response `data` (jika wajah cocok `is_matched=true`):
```json
{
    "id": 1,
    "full_name": "Budi Santoso",
    "nik": "3171234567890123",
    "status": "pending",
    "extracted_nik": "3171234567890123",
    "face_detected_in_ktp": true,
    "face_detected_in_selfie": true,
    "face_similarity_score": 0.92,
    "face_matched": true,
    "kyc_notes": null,
    "rejection_reason": null,
    "reviewed_at": null,
    "created_at": "2026-12-01T10:00:00Z"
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

Pesan kegagalan KYC:
- `Wajah pada foto KTP tidak terdeteksi. Silakan foto ulang KTP dengan jelas.`
- `Wajah pada foto selfie tidak terdeteksi. Silakan ambil ulang foto selfie.`
- `Wajah pada selfie tidak cocok dengan foto KTP.`

#### `GET /fundraiser-verifications/me`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": {
        "fundraiser_status": "approved",
        "application": {
            "id": 1,
            "full_name": "Budi Santoso",
            "nik": "3171234567890123",
            "status": "approved",
            "extracted_nik": "3171234567890123",
            "face_detected_in_ktp": true,
            "face_detected_in_selfie": true,
            "face_similarity_score": 0.92,
            "face_matched": true,
            "kyc_notes": null,
            "rejection_reason": null,
            "reviewed_at": "2026-12-01T12:00:00Z",
            "created_at": "2026-12-01T10:00:00Z"
        }
    },
    "success": true
}
```

---

### Campaign Milik User

#### `GET /my-campaigns?per_page=15`

Response `data`: array campaign milik user dengan relasi `category`, `user`, `item_requirements`, `dropoff_locations`.

#### `POST /my-campaigns`

Request:
```json
{
    "category_id": 1,
    "title": "Bantu Korban Bencana",
    "description": "Deskripsi campaign",
    "donation_type": "both",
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
        "donation_type": "both",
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
        "item_requirements": [],
        "dropoff_locations": [],
        "created_at": "2026-12-01T10:00:00Z",
        "updated_at": "2026-12-01T10:00:00Z"
    },
    "success": true
}
```

#### `GET /my-campaigns/1` — sama format response seperti `POST /my-campaigns`.

#### `PUT /my-campaigns/1` — request & response sama seperti `POST` dengan field yang diubah.

#### `GET /my-campaigns/1/preview` — response detail campaign untuk preview (format sama seperti detail publik tapi tanpa `is_bookmarked` dan dengan data `admin_notes`).

#### `POST /my-campaigns/1/submit`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Campaign diajukan untuk review" },
    "data": { ...campaign dengan status "pending_verification"... },
    "success": true
}
```

#### `DELETE /my-campaigns/1` — response sukses tanpa data.

---

### Kebutuhan Barang (Item Requirements)

#### `GET /my-campaigns/1/item-requirements`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": [
        {
            "id": 1,
            "campaign_id": 1,
            "item_category_id": 1,
            "item_name": "Beras",
            "specification": "Kualitas medium",
            "accepted_conditions": ["new", "sealed"],
            "unit": "kg",
            "target_quantity": null,
            "collected_quantity": 25,
            "progress_percentage": 25.0,
            "item_category": {
                "id": 1,
                "name": "Beras",
                "slug": "beras",
                "type": "food",
                "default_unit": "kg",
                "min_quantity": 1,
                "allowed_conditions": ["new", "sealed"],
                "requires_expiry": true,
                "min_expiry_days": 30,
                "requires_medicine_type": false,
                "icon": "🍚"
            },
            "created_at": "2026-12-01T10:00:00Z",
            "updated_at": "2026-12-01T10:00:00Z"
        }
    ],
    "success": true
}
```

#### `POST /my-campaigns/1/item-requirements`

Pilih kategori dari `GET /master-data`. Untuk satu kategori, seluruh field selain `item_category_id` opsional dan akan memakai default kategori; gunakan `item_category_ids` untuk membuat beberapa requirement dengan default tersebut sekaligus.

Request satu kategori dengan override:
```json
{
    "item_category_id": 1,
    "item_name": "Beras",
    "specification": "Kualitas medium",
    "accepted_conditions": ["new"],
    "unit": "kg",
    "target_quantity": 100
}
```

Request banyak kategori:
```json
{ "item_category_ids": [1, 2, 3] }
```

Response: detail requirement untuk satu kategori, atau array requirement untuk `item_category_ids`.

#### `PUT /my-campaigns/1/item-requirements/sync`

Menyelaraskan seluruh kategori requirement campaign dengan daftar yang dikirim. Requirement yang tidak tercantum dihapus hanya bila belum memiliki barang diterima (`collected_quantity = 0`).

```json
{ "item_category_ids": [1, 3] }
```

Response: array requirement setelah sinkronisasi.

#### `GET /my-campaigns/1/item-requirements/1` — detail single requirement.

#### `PUT /my-campaigns/1/item-requirements/1` — update requirement.

#### `DELETE /my-campaigns/1/item-requirements/1` — hapus requirement.

---

### Lokasi Penyerahan (Campaign Locations)

#### `GET /my-campaigns/1/locations`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil" },
    "data": [
        {
            "id": 1,
            "pivot": {
                "campaign_id": 1,
                "location_id": 1,
                "name": "Gudang DonDu",
                "address": "Jl. Contoh No. 1",
                "city": "Jakarta",
                "latitude": -6.2088,
                "longitude": 106.8456,
                "pic_name": "Budi",
                "pic_phone": "+628123456789",
                "operational_hours": "Senin-Sabtu 08:00-17:00",
                "is_master": false
            },
            "name": "Gudang DonDu",
            "address": "Jl. Contoh No. 1",
            "city": "Jakarta",
            "latitude": -6.2088,
            "longitude": 106.8456,
            "pic_name": "Budi",
            "pic_phone": "+628123456789",
            "operational_hours": "Senin-Sabtu 08:00-17:00",
            "is_active": true,
            "campaign_id": null
        }
    ],
    "success": true
}
```

#### `POST /my-campaigns/1/locations` (lokasi kustom)

Request:
```json
{
    "name": "Gudang DonDu",
    "address": "Jl. Contoh No. 1",
    "operational_hours": "Senin-Sabtu 08:00-17:00",
    "pic_name": "Budi",
    "pic_phone": "+628123456789"
}
```

#### `POST /my-campaigns/1/locations` (posko master)

Request:
```json
{ "location_id": 1 }
```

#### `GET /my-campaigns/1/locations/1` — detail lokasi.

#### `PUT /my-campaigns/1/locations/1` — update lokasi kustom (posko master → 403).

#### `DELETE /my-campaigns/1/locations/1` — hapus relasi (posko master) atau soft-delete (lokasi kustom).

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

> Catatan: `card_token_id` wajib diisi jika `payment_method` = `credit_card`. Minimal `amount` bergantung pada `payment_method`: `10000` (`bcava`, `credit_card`, `indomaret`, `bca_klikpay`, `danamonva`, `permatava`), `5000` (`akulaku`), `1000` untuk metode lainnya. `payment_method` dinormalisasi ke lowercase.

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

### Donasi Barang

#### `POST /item-donations`

Request:
```json
{
    "requirement_id": 1,
    "quantity": 10,
    "condition": "new",
    "image_path": "item_images/1/donation.jpg",
    "metadata": {
        "product_name": "Beras Premium 5 kg",
        "brand": "Beras Nusantara",
        "size_volume": "5 kg"
    },
    "expired_at": "2026-12-10T23:59:59Z",
    "notes": "Kirim ke gudang utama",
    "location_id": 1,
    "dropoff_schedule": "2026-12-05 10:00"
}
```

`metadata.product_name` wajib (maksimum 150 karakter). Ikuti metadata kategori dari `GET /master-data`: `quantity` minimal memenuhi `min_quantity`, `condition` harus diperbolehkan kategori dan requirement, serta `expired_at` wajib dan memenuhi `min_expiry_days` bila `requires_expiry` bernilai `true`. Kategori dengan `requires_medicine_type: true` juga mewajibkan `metadata.medicine_type` (`otc`, `limited_otc`, `vitamin_supplement`, atau `first_aid`) dan hanya menerima kondisi `new` atau `sealed`.

Response:
```json
{
    "meta": { "code": 201, "status": "success", "message": "Donasi barang dibuat" },
    "data": {
        "id": 1,
        "donation_code": "DND-26-000001",
        "campaign_id": 5,
        "requirement_id": 1,
        "item_name": "Beras",
        "unit": "kg",
        "total_quantity": 10,
        "condition": "new",
        "metadata": { "merk": "Beras Premium" },
        "expired_at": "2026-12-10T23:59:59Z",
        "notes": "Kirim ke gudang utama",
        "status": "scheduled",
        "campaign": { "id": 5, "title": "Bantu Korban Bencana" },
        "images": [],
        "allocation": null,
        "created_at": "2026-12-01T10:00:00Z"
    },
    "success": true
}
```

#### `GET /item-donations/history?per_page=15` — riwayat donasi barang user.

#### `GET /item-donations/1` — detail donasi barang.

#### `PATCH /item-donations/1/cancel` — batalkan donasi saat `scheduled`/`waiting_delivery`.

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Donasi barang dibatalkan" },
    "data": { "id": 1, "status": "cancelled" },
    "success": true
}
```

---

### Fundraiser Monitoring & Transparansi

#### `GET /fundraiser/campaigns/{id}/donations?status=received&per_page=15`

Query parameters: `status` (`scheduled`, `waiting_delivery`, `received`, `cancelled`, `in_distribution`, `distributed`), `code`, `location_id`, `per_page`, `page`.

Response `data`: progress kebutuhan barang dan daftar alokasi donasi masuk.

#### `PUT /fundraiser/item-allocations/1/receive`

Response:
```json
{
    "meta": { "code": 200, "status": "success", "message": "Barang diterima" },
    "data": {
        "id": 1,
        "donation_id": 1,
        "location_id": 1,
        "allocated_quantity": 10,
        "received_quantity": 10,
        "receive_status": "received",
        "received_at": "2026-12-05T10:30:00Z",
        "received_by": 2,
        "location": { "id": 1, "name": "Gudang DonDu" }
    },
    "success": true
}
```

#### `PUT /fundraiser/item-allocations/1/status`

Request:
```json
{ "status": "in_distribution" }
```

Status valid: `received` → `in_distribution` → `distributed`.

#### `GET /fundraiser/withdrawals` — daftar pengajuan pencairan milik fundraiser.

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

Response:
```json
{
    "meta": { "code": 201, "status": "success", "message": "Pengajuan pencairan dikirim" },
    "data": {
        "id": 1,
        "campaign_id": 1,
        "user_id": 2,
        "amount": 5000000.0,
        "bank_name": "BCA",
        "bank_account_number": "1234567890",
        "bank_account_name": "Budi Santoso",
        "purpose_note": "Beli beras dan air mineral",
        "proof_transfer_url": null,
        "transfer_reference": null,
        "status": "pending",
        "admin_notes": null,
        "reviewed_at": null,
        "processed_at": null,
        "campaign": { "id": 1, "title": "Bantu Korban Bencana" },
        "user": { "id": 2, "name": "Budi Santoso", "email": "fundraiser@example.com" },
        "created_at": "2026-12-01T10:00:00Z"
    },
    "success": true
}
```

#### `GET /fundraiser/campaigns/{id}/usage-reports?per_page=15` — daftar laporan penggunaan dana & barang milik fundraiser.

Response `data` (paginated):
```json
{
    "meta": { "code": 200, "status": "success", "message": "Berhasil", "pagination": {...} },
    "data": [
        {
            "id": 1,
            "campaign_id": 1,
            "report_type": "money",
            "amount_used": 3000000.0,
            "description": "Beli beras 100kg",
            "receipt_image_url": "https://example.com/storage/reports/1/receipt.jpg",
            "created_at": "2026-12-01T10:00:00Z"
        }
    ],
    "success": true
}
```

#### `POST /fundraiser/campaigns/{id}/usage-reports` (multipart/form-data)

Request (type=money):
```json
{
    "report_type": "money",
    "amount_used": 3000000,
    "description": "Beli beras 100kg",
    "receipt_image": [file bukti]
}
```

Request (type=item):
```json
{
    "report_type": "item",
    "items_distributed": [
        { "requirement_id": 1, "quantity": 50, "notes": "Disalurkan ke RT 01" }
    ],
    "description": "Penyaluran beras ke warga",
    "receipt_image": [file bukti opsional]
}
```

Response: detail laporan yang dibuat.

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

#### `GET /admin/locations` — daftar posko master.

#### `POST /admin/locations`

Request:
```json
{
    "name": "Posko Baru",
    "address": "Jl. Baru No. 1",
    "city": "Jakarta",
    "latitude": -6.2088,
    "longitude": 106.8456,
    "pic_name": "Admin",
    "pic_phone": "+628123456789",
    "operational_hours": "Senin-Sabtu 08:00-17:00",
    "is_active": true
}
```

#### `PUT /admin/locations/1` — update.

#### `DELETE /admin/locations/1` — hapus (422 jika masih dipakai).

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

#### `GET /admin/item-donations?status=received&per_page=15` — monitoring donasi barang.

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
{ "admin_notes": "NIK tidak valid" }
```

#### `POST /admin/fundraiser-verifications/1/reject-automated`

Request:
```json
{ "rejection_reason": "Foto KTP tidak jelas" }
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

#### `POST /admin/campaigns/1/approve` — setujui (opsional `admin_notes`).

#### `POST /admin/campaigns/1/reject` — tolak (opsional `admin_notes`).

#### `POST /admin/campaigns/1/revision` — revisi (opsional `admin_notes`).

---

### Withdrawal Review (Admin)

#### `GET /admin/withdrawals?status=pending&per_page=15` — antrean pencairan.

#### `PUT /admin/withdrawals/1/verify`

Request (disbursed):
```json
{
    "status": "disbursed",
    "transfer_reference": "TRF-20261201-001",
    "transfer_proof": [file bukti transfer]
}
```

Request (rejected):
```json
{
    "status": "rejected",
    "admin_notes": "Saldo tidak mencukupi"
}
```

---

### Konfigurasi Payment Gateway

| Variabel `.env` | Deskripsi |
|---|---|
| `PAYMENT_GATEWAY_DRIVER` | `simulated` (default) atau `midtrans` |
| `MIDTRANS_IS_PRODUCTION` | `true` untuk production, `false` untuk sandbox |
| `MIDTRANS_SERVER_KEY` | Server Key dari Midtrans Dashboard |
| `MIDTRANS_CLIENT_KEY` | Client Key dari Midtrans Dashboard |
| `PAYMENT_CALLBACK_TOKEN` | Token rahasia untuk verifikasi webhook simulated driver |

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
| `ovo` | ✓ | ✗ | Tidak didukung Midtrans Core API |
| `dana` | ✓ | ✗ | Tidak didukung Midtrans Core API |
| `credit_card` | ✓ | ✗ | Tidak didukung Midtrans Core API |
| `indomaret` | ✓ | ✗ | Tidak didukung Midtrans Core API |
| `alfamart` | ✓ | ✗ | Tidak didukung Midtrans Core API |
| `kredivo` | ✓ | ✗ | Tidak didukung Midtrans Core API |
| `bca_klikpay` | ✓ | ✗ | Tidak didukung Midtrans Core API |
| `bca_va` (alias `va_bri`, `bri_va`) | ✓ | ✓ | Alias untuk `bcava` |
| `cstore_indomaret` (alias `indomaret`) | ✓ | ✗ | Alias untuk `indomaret` |
| `klikpay` (alias `bca_klikpay`) | ✓ | ✗ | Alias untuk `bca_klikpay` |
| `cc`/`card` (alias `credit_card`) | ✓ | ✗ | Alias untuk `credit_card` |

> **Catatan:** Beberapa metode memiliki alias untuk kemudahan penggunaan.

---

### Konfigurasi Automated KYC

```env
KYC_SERVICE_URL=https://dondu-kyc-api.onrender.com
KYC_SERVICE_API_KEY=
```

---

### Status Enum (English `snake_case`)

| Domain | Nilai |
|---|---|
| Account status | `active`, `inactive`, `under_review` |
| Fundraiser status | `none`, `pending_verification`, `revision_needed`, `approved`, `rejected` |
| Campaign status | `draft`, `pending_verification`, `revision_needed`, `active`, `completed`, `rejected` |
| Donation type | `money`, `item`, `both` |
| Item category type | `food`, `goods` |
| Item condition | `new`, `good_used`, `sealed` |
| Money donation | `pending`, `paid`, `failed`, `expired` |
| Item donation / allocation | `scheduled`, `waiting_delivery`, `received`, `cancelled`, `in_distribution`, `distributed` |
| Item claim | `pending_approval`, `approved`, `picked_up`, `rejected` |
| Withdrawal | `pending`, `disbursed`, `rejected` |
| Usage report type | `money`, `item` |

---

### Kode HTTP

Kode utama yang digunakan adalah `200`, `201`, `400`, `401`, `403`, `404`, `422`, dan `500`. Endpoint webhook menggunakan `401` untuk signature tidak valid dan `404` jika transaksi tidak ditemukan.
