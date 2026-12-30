# ERD DonDu

Dokumen ini merangkum ERD konseptual dan struktur entitas implementasi aplikasi DonDu. ERD menggunakan notasi Chen dan mengelompokkan relasi menjadi pengguna, campaign, donasi barang, donasi uang, serta sistem notifikasi & pengaturan.

> **Catatan Konvensi Database:**
> - Primary key (`PK`) seluruh tabel implementasi menggunakan **`id`** (bukan `user_id`, `campaign_id`, dsb.).
> - Semua nilai enum/status menggunakan bahasa Inggris **`snake_case`**.

## Entitas

### Pengguna dan fundraiser

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `users` | `id`, `name`, `email`, `password`, `phone`, `role`, `account_status`, `fundraiser_status`, `address`, `google_id`, `avatar`, `notification_preferences` (JSON, nullable) |
| `fundraiser_applications` | `id`, `user_id`, `application_number`, `full_name`, `nik`, `birth_place`, `birth_date`, `phone`, `ktp_address`, `gender`, `ktp_image_path`, `selfie_image_path`, `extracted_nik`, `face_detected_in_ktp`, `face_detected_in_selfie`, `face_similarity_score`, `face_matched`, `kyc_notes`, `reviewed_by`, `rejection_reason`, `ktp_number`, `ktp_image_url` (path privat), `bank_name`, `bank_account_number`, `bank_account_name`, `bank_account_holder`, `agreed_terms`, `email_verified_at`, `submitted_at`, `status` (`draft`, `pending`, `approved`, `revision_needed`, `rejected`), `admin_notes`, `reviewed_at` |

`users` dapat membuat campaign, menyimpan bookmark, berkomentar pada campaign (`campaign_comments`), melakukan donasi uang/barang, dan mengajukan verifikasi fundraiser. Satu user dapat memiliki banyak pengajuan fundraiser; setiap pengajuan terkait dengan satu user.

### Campaign

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `campaigns` | `id`, `user_id`, `category_id`, `title`, `description`, `poster_url`, `purpose`, `beneficiaries`, `fund_usage_plan`, `donation_type`, `target_amount`, `collected_amount`, `donor_count`, `start_date`, `end_date`, `status`, `admin_notes`, `reviewed_at` |
| `campaign_categories` | `id`, `name`, `slug`, `icon` |
| `bookmarks` | `id`, `user_id`, `campaign_id`, `deleted_at`, `created_at`, `updated_at` |
| `campaign_comments` | `id`, `campaign_id`, `user_id`, `parent_id` (nullable), `content`, `deleted_at`, `created_at`, `updated_at` |

Satu user dapat membuat banyak campaign. Setiap campaign berada pada satu kategori, sedangkan satu kategori dapat digunakan banyak campaign. Campaign tidak menggunakan kolom `slug`; identifikasi publik menggunakan `id`. Campaign saat ini hanya memakai donasi uang (`donation_type = money`). Tabel pivot `campaign_locations` (beserta `locations`) sudah dihapus dan tidak dipakai oleh alur pembuatan campaign donasi uang. Relasi user–campaign pada bookmark bersifat many-to-many melalui `bookmarks`. Komentar publik dan balasan disimpan pada `campaign_comments` (dengan `parent_id` opsional untuk balasan).

### Donasi barang (Marketplace Mode)

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `item_categories` | `id`, `name`, `slug`, `type` (`food`, `goods`), `default_unit`, `min_quantity`, `requires_expiry`, `icon` |
| `item_donations` | `id`, `user_id`, `item_category_id`, `title`, `description`, `condition`, `quantity`, `unit`, `status`, `pickup_province`, `pickup_city`, `pickup_district`, `pickup_latitude`, `pickup_longitude`, `pickup_radius_km`, `expired_at`, `metadata`, `availability_type`, `tags`, `sku`, `meetup_preferences`, `rejection_reason`, `reviewed_by`, `reviewed_at` |
| `item_images` | `id`, `item_donation_id`, `image_path`, `is_primary`, `sort_order` |

`item_donations` adalah model donasi barang mandiri (P2P marketplace). Setiap donasi barang milik satu user dan satu item_category. Donasi dapat memiliki banyak `item_images`. Status utama: `draft`, `pending_moderation`, `available`, `unavailable`, `rejected`.

### Donasi uang dan pembayaran

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `money_donations` | `id`, `user_id`, `campaign_id`, `transaction_code`, `payment_code`, `payment_method`, `payment_url`, `amount`, `donor_name`, `is_anonymous`, `message`, `payment_status`, `paid_at`, `expired_at` |
| `payment_logs` | `id`, `money_donation_id`, `external_reference`, `payment_channel`, `raw_payload`, `webhook_status`, `received_at` |

Satu user dapat memberikan banyak donasi uang dan satu campaign dapat menerima banyak donasi uang. Setiap transaksi uang dapat memiliki banyak log pembayaran untuk mencatat callback/webhook atau simulasi payment gateway.

### Pencairan dan transparansi

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `withdrawals` | `id`, `user_id`, `campaign_id`, `amount`, `purpose_note`, `bank_name`, `bank_account_number`, `bank_account_name`, `proof_transfer_url`, `transfer_reference`, `status`, `admin_notes`, `processed_at`, `reviewed_at` |
| `usage_reports` | `id`, `campaign_id`, `withdrawal_id`, `report_type`, `title`, `description`, `amount_used` (nullable), `items_distributed` (nullable), `receipt_image_url` (nullable), `reported_at` |

Campaign dapat memiliki banyak pengajuan pencairan dan laporan penggunaan dana (`report_type = money`).

### Notifikasi, audit log, dan pengaturan platform

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `notifications` | `id`, `user_id`, `type`, `title`, `message`, `data`, `read_at`, `created_at` |
| `audit_logs` | `id`, `user_id` (nullable), `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `notes`, `created_at` |
| `settings` | `id`, `key`, `value`, `type`, `description`, `updated_at` |

## Relasi utama

| Relasi | Kardinalitas | Makna |
|---|---:|---|
| `users` — `fundraiser_applications` | 1:N | User mengajukan verifikasi fundraiser. |
| `users` — `campaigns` | 1:N | User membuat campaign. |
| `campaigns` — `campaign_categories` | N:1 | Campaign dikategorikan. |
| `users` — `campaigns` melalui `bookmarks` | M:N | User menyimpan campaign. |
| `users` — `campaign_comments` | 1:N | User mengirim komentar/balasan. |
| `campaigns` — `campaign_comments` | 1:N | Campaign memiliki komentar publik. |
| `item_categories` — `item_donations` | 1:N | Kategori barang memiliki banyak donasi. |
| `item_donations` — `item_images` | 1:N | Donasi barang memiliki banyak gambar. |
| `users` — `item_donations` | 1:N | User membuat banyak donasi barang. |
| `users` — `money_donations` | 1:N | User melakukan donasi uang. |
| `campaigns` — `money_donations` | 1:N | Campaign menerima donasi uang. |
| `money_donations` — `payment_logs` | 1:N | Transaksi memiliki riwayat callback pembayaran. |
| `users` — `withdrawals` | 1:N | Penggalang mengajukan pencairan. |
| `campaigns` — `withdrawals` | 1:N | Pencairan terkait campaign. |
| `campaigns` — `usage_reports` | 1:N | Campaign memiliki laporan transparansi. |
| `users` — `notifications` | 1:N | User menerima notifikasi sistem. |

## Status enum (English `snake_case`)

- **Account status (`AccountStatus`):** `active`, `inactive`, `under_review`.
- **Fundraiser status (`FundraiserStatus`):** `none`, `draft`, `pending`, `pending_verification`, `revision_needed`, `approved`, `rejected`.
- **Campaign status (`CampaignStatus`):** `draft`, `pending_verification`, `revision_needed`, `active`, `completed`, `deactivated`, `rejected`.
- **Donation type (`DonationType`):** `money` (campaign hanya memakai donasi uang).
- **Item condition (`ItemCondition`):** `new`, `good_used`, `sealed`.
- **Item availability (`ItemAvailabilityType`):** `single_item`, `in_stock`.
- **Item donation status (`ItemDonationStatus`):** `draft`, `pending_moderation`, `available`, `unavailable`, `rejected`.
- **Money donation (`MoneyDonationStatus`):** `pending`, `paid`, `failed`, `expired`.
- **Withdrawal (`WithdrawalStatus`):** `pending`, `approved`, `processing`, `disbursed`, `rejected`.
- **Usage report (`UsageReportType`):** `money`.

## Perubahan arsitektural

### Penyederhanaan Donasi Barang (Marketplace Mode)

Penggunaan donasi barang telah diubah dari model **campaig-centric** ke model **P2P marketplace**:

- `campaign_item_requirements` dihapus → donor langsung pilih item category
- `campaign_locations` & `locations` master dihapus → donor tentukan lokasi penyerahan langsung
- `item_donation_locations` (alokasi) dihapus → tidak ada alokasi; donor tentukan pickup point
- Barang tidak lagi dikaitkan ke campaign, melainkan langsung ke donor & donee

Endpoint khusus:
- `GET /campaigns/{id}/comments` — komentar utama berpaginasi; `GET /comments/{id}/replies` — balasan komentar utama berpaginasi
- `GET /item-donations` — katalog publik; `POST /item-donations` — buat donasi barang (butuh `auth:sanctum`)
- `GET /my/item-donations` — donasi milik user
- `POST /item-donations/{id}/submit` — publikasi ke moderasi
