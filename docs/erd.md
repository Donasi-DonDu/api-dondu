# ERD DonDu

Dokumen ini merangkum ERD konseptual dan struktur entitas implementasi aplikasi DonDu. ERD menggunakan notasi Chen dan mengelompokkan relasi menjadi pengguna, campaign, donasi barang, donasi uang, lokasi posko, serta sistem notifikasi & pengaturan.

> **Catatan Konvensi Database:**
> - Primary key (`PK`) seluruh tabel implementasi menggunakan **`id`** (bukan `user_id`, `campaign_id`, dsb.).
> - Relasi konseptual ERD **`DIALOKASIKAN_KE`** direalisasikan sebagai tabel **`item_donation_locations`**.
> - Seluruh nilai enum/status menggunakan bahasa Inggris **`snake_case`**.

## Entitas

### Pengguna dan fundraiser

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `users` | `id`, `name`, `email`, `password`, `phone`, `role`, `account_status`, `fundraiser_status`, `address`, `google_id`, `avatar`, `notification_preferences` (JSON, nullable) |
| `fundraiser_applications` | `id`, `user_id`, `ktp_number`, `ktp_image_url` (path privat), `bank_name`, `bank_account_number`, `bank_account_name`, `agreed_terms`, `status`, `admin_notes`, `reviewed_at` |

`users` dapat membuat campaign, menyimpan bookmark, berkomentar pada campaign (`campaign_comments`), melakukan donasi uang/barang, mengajukan klaim, dan mengajukan verifikasi fundraiser. Satu user dapat memiliki banyak pengajuan fundraiser; setiap pengajuan terkait dengan satu user.

### Campaign

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `campaigns` | `id`, `user_id`, `category_id`, `title`, `description`, `poster_url`, `purpose`, `beneficiaries`, `fund_usage_plan`, `donation_type`, `target_amount`, `collected_amount`, `donor_count`, `start_date`, `end_date`, `status`, `admin_notes`, `reviewed_at` |
| `campaign_categories` | `id`, `name`, `slug`, `icon` |
| `campaign_item_requirements` | `id`, `campaign_id`, `item_category_id`, `item_name`, `specification`, `accepted_conditions`, `unit`, `target_quantity` (nullable), `collected_quantity` |
| `campaign_locations` | `id`, `campaign_id`, `location_id` |
| `bookmarks` | `id`, `user_id`, `campaign_id`, `deleted_at`, `created_at`, `updated_at` |
| `campaign_comments` | `id`, `campaign_id`, `user_id`, `parent_id` (nullable), `content`, `deleted_at`, `created_at`, `updated_at` |

Satu user dapat membuat banyak campaign. Setiap campaign berada pada satu kategori, sedangkan satu kategori dapat digunakan banyak campaign. Campaign tidak menggunakan kolom `slug`; identifikasi publik menggunakan `id`. Relasi user–campaign pada bookmark bersifat many-to-many melalui `bookmarks`. Komentar publik dan balasan disimpan pada `campaign_comments` (dengan `parent_id` opsional untuk balasan dan status `is_fundraiser` diturunkan dari kepemilikan campaign).

### Donasi barang dan klaim

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `item_categories` | `id`, `name`, `slug`, `description`, `examples`, `type`, `unit`, `default_unit`, `min_quantity`, `guidelines` (JSON), `allowed_conditions` (JSON), `requires_expiry`, `min_expiry_days`, `requires_medicine_type`, `icon` |
| `item_donations` | `id`, `user_id`, `campaign_id`, `item_category_id`, `requirement_id`, `donation_code`, `item_name`, `total_quantity`, `unit`, `specifications`, `condition`, `rejected_condition`, `expired_at`, `description`, `metadata`, `status` |
| `item_images` | `id`, `item_donation_id`, `image_url`, `is_primary` |
| `item_claims` | `id`, `item_donation_id`, `location_id`, `user_id`, `quantity_claimed`, `claim_date`, `status`, `notes` |

`item_donations` dikategorikan oleh `item_categories`, dapat merujuk kebutuhan spesifik pada `campaign_item_requirements` (`requirement_id`), memiliki kode unik `donation_code` serta `metadata` (JSON; termasuk nama produk dan tipe obat saat diwajibkan kategori), memiliki banyak `item_images`, dan dapat dialokasikan ke banyak lokasi penyerahan. Aturan kategori menentukan kondisi barang, jumlah minimum, serta kebutuhan kedaluwarsa atau tipe obat. User dapat mengajukan klaim atas donasi barang melalui `item_claims`.

### Lokasi dan alokasi

| Entitas (Tabel) | Kolom Utama |
|---|---|
| `locations` | `id`, `campaign_id` (nullable), `name`, `address`, `city`, `latitude`, `longitude`, `pic_name`, `pic_phone`, `operational_hours`, `is_active` |
| `item_donation_locations` (Relasi ERD `DIALOKASIKAN_KE`) | `id`, `item_donation_id`, `location_id`, `allocated_quantity`, `dropoff_schedule` (nullable), `status`, `received_by` (FK `users.id`, nullable), `received_at` |

Satu campaign dapat terhubung ke banyak lokasi master maupun lokasi khusus melalui pivot `campaign_locations` (`locations.campaign_id` bersifat `nullable`). Donasi barang dapat dialokasikan ke beberapa lokasi melalui `item_donation_locations` (`DIALOKASIKAN_KE`), membawa atribut jumlah alokasi, jadwal pengantaran (`dropoff_schedule`, nullable), status penerimaan, dan waktu penerimaan.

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

Campaign dapat memiliki banyak pengajuan pencairan dan laporan penggunaan (`money` maupun `item`). Untuk laporan barang (`report_type = item`), `amount_used` dan `receipt_image_url` bersifat `nullable`.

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
| `campaigns` — `campaign_item_requirements` | 1:N | Campaign mendefinisikan kebutuhan barang terstruktur. |
| `campaigns` — `locations` melalui `campaign_locations` | M:N | Campaign memilih lokasi posko/penyerahan. |
| `users` — `campaigns` melalui `bookmarks` | M:N | User menyimpan campaign. |
| `users` — `campaign_comments` | 1:N | User mengirim komentar/balasan. |
| `campaigns` — `campaign_comments` | 1:N | Campaign memiliki komentar publik. |
| `campaigns` — `item_donations` | 1:N | Campaign menerima donasi barang. |
| `campaign_item_requirements` — `item_donations` | 1:N | Donasi barang memenuhi kebutuhan spesifik. |
| `item_categories` — `item_donations` | 1:N | Donasi barang memiliki kategori. |
| `item_donations` — `item_images` | 1:N | Donasi barang memiliki dokumentasi foto. |
| `item_donations` — `locations` melalui `item_donation_locations` (`DIALOKASIKAN_KE`) | M:N | Donasi barang dibagi ke titik penyerahan. |
| `users` — `money_donations` | 1:N | User melakukan donasi uang. |
| `campaigns` — `money_donations` | 1:N | Campaign menerima donasi uang. |
| `money_donations` — `payment_logs` | 1:N | Transaksi memiliki riwayat callback pembayaran. |
| `users` — `withdrawals` | 1:N | Penggalang mengajukan pencairan. |
| `campaigns` — `withdrawals` | 1:N | Pencairan terkait campaign. |
| `campaigns` — `usage_reports` | 1:N | Campaign memiliki laporan transparansi. |
| `item_donations` — `item_claims` | 1:N | Donasi barang dapat diklaim. |
| `users` — `item_claims` | 1:N | User mengajukan klaim barang. |
| `users` — `notifications` | 1:N | User menerima notifikasi sistem. |

## Status enum (English `snake_case`)

- **Account status (`AccountStatus`):** `active`, `inactive`, `under_review`.
- **Fundraiser status (`FundraiserStatus`):** `none`, `pending_verification`, `revision_needed`, `approved`, `rejected`.
- **Campaign status (`CampaignStatus`):** `draft`, `pending_verification`, `revision_needed`, `active`, `completed`, `rejected`.
- **Donation type (`DonationType`):** `money`, `item`, `both`.
- **Item category type (`ItemCategoryType`):** `food`, `goods`.
- **Item condition (`condition`):** `new`, `like_new`, `good`, `fair`, `used`.
- **Money donation (`payment_status` - mode simulasi MVP):** `pending`, `paid`, `failed`, `expired`.
- **Item donation / allocation (`ItemDonationStatus`):** `scheduled`, `waiting_delivery`, `received`, `cancelled`, `in_distribution`, `distributed`.
- **Item claim (`ItemClaimStatus`):** `pending_approval`, `approved`, `picked_up`, `rejected`.
- **Withdrawal (`WithdrawalStatus`):** `pending`, `disbursed`, `rejected`.
- **Usage report (`UsageReportType`):** `money`, `item`.
