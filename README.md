# DonDu — Backend REST API

[![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Insomnia](https://img.shields.io/badge/Insomnia-4000BF?style=for-the-badge&logo=insomnia&logoColor=white)](https://insomnia.rest)

Layanan RESTful API untuk platform donasi DonDu, mendukung donasi uang maupun barang (kebutuhan). API menangani otentikasi multi-role, validasi inventaris barang, integrasi gateway pembayaran, dan pencatatan lengkap riwayat transaksi.

Detail campaign publik menyembunyikan kontak pribadi fundraiser dan rincian rekening/bukti transfer. Bukti transfer serta gambar percakapan baru disimpan privat; lihat [katalog endpoint](docs/endpoint_dondu.md) dan [spesifikasi API](docs/api-spec.md) untuk kontrak respons.

---

## Stack Teknis & Persyaratan

| Komponen | Versi |
|----------|-------|
| **Bahasa & Framework** | PHP 8.3+ / Laravel 13 |
| **Database** | SQLite (default di `.env.example`) / PostgreSQL (Supabase) / MySQL 8.0+ |
| **Otentikasi** | Laravel Sanctum (Personal Access Tokens) |
| **Gateway Pembayaran** | Midtrans (Snap / Core API Sandbox) |
| **Documentasi API** | **Postman** / **Insomnia** (collection: `docs/API_DONDU_COMPLETE.yaml`) |

---

## Memulai Cepat

### 1. Clone Repository
```bash
git clone https://github.com/projectdondu-humma/api-dondu.git
cd api-dondu
```

### 2. Install Dependencies
```bash
composer install
```

### 3. Konfigurasi Lingkungan
```bash
cp .env.example .env
php artisan key:generate
```
Perbarui `.env` dengan kredensial database (`DB_*`) dan kunci sandbox Midtrans.

### 4. Migrasi & Seeding Database
```bash
php artisan migrate --seed
```

### 5. Jalankan Server Lokal
```bash
php artisan serve
```
URL API dasar: `http://localhost:8000/api`

---

## Dokumentasi API (Insomnia)

Kumpulan lengkap endpoint REST API disediakan sebagai file koleksi Insomnia 5.x:

**File:** `docs/API_DONDU_COMPLETE.yaml`

### Mengimpor ke Insomnia

1. Buka **Insomnia** → klik menu **dropdown** (kiri atas) → **Import/Export** → **Import Data**
2. Pilih **From File** → pilih `docs/API_DONDU_COMPLETE.yaml`
3. Pilih format **Insomnia Collection** → klik **Import**
4. Koleksi **"API_DONDU"** akan muncul beserta semua endpoint, variabel environment, dan script test otomatis

### Mengimpor ke Postman

Postman dapat mengimpor koleksi Insomnia v5 langsung:

1. Buka **Postman** → klik **Import** (kiri atas)
2. Seret dan lepas `docs/API_DONDU_COMPLETE.yaml` atau klik **Upload Files**
3. Postman akan mengonversi koleksi secara otomatis
4. Lihat koleksi yang diimpor di **Collections** → **API_DONDU**

> **Catatan:** Script test spesifik Insomnia (`insomnia.*`) tidak akan dieksekusi di Postman. Definisi request, header, contoh body, dan variabel environment akan diimpor dengan benar.

### Variabel Environment

Koleksi menyertakan environment dasar dengan variabel berikut:

| Variabel | Deskripsi | Contoh |
|----------|-----------|--------|
| `url-local` | Alamat base URL pengembangan | `http://localhost:8000` |
| `url` | Base URL produksi | `https://api.dondu.id` |
| `access_token` | Token Sanctum (diisi otomatis setelah login) | `1│abcd...` |
| `user_id` | ID pengguna terotentikasi (diisi otomatis) | `1` |

Setelah diimpor, pilih environment **API_DONDU** dari dropdown environment (kanan atas) sebelum mengirim request.

---

## Arsitektur & Konvensi

Proyek ini mengikuti lapisan arsitektur ketat dengan prinsip SOLID:

```
app/
├── Contracts/           # Interfaces domain-agnostis (misal, TransactionManagerInterface)
├── Support/             # Implementasi infrastruktur Laravel-specific
├── Repositories/
│   ├── Contracts/       # Interface repository per entitas domain
│   └── Eloquents/       # Implementasi Eloquent (semua query DB di sini)
├── Services/            # Logika bisnis (tidak langsung Eloquent)
├── Http/
│   ├── Requests/        # Form Requests (validasi + normalisasi)
│   ├── Resources/       # JSON Resources (serialisasi response)
│   └── Controllers/     # Orkestrasi HTTP saja
└── Helpers/             # Konstanta & pesan
```

**Aturan Utama:**
- Controller hanya mengorkestrasi; tidak ada query DB atau logika bisnis
- Service menggunakan **Contract** Repository (Inversi Ketergantungan)
- semua akses database berada di `Repositories/Eloquents/`
- Respons menggunakan kelas `JsonResource` (standar envelope: `meta` + `data`)
- Transaksi dikelola melalui `TransactionManagerInterface` (hanya di layer Service)

---

## Setup AI Coding Assistant (Graphify)

Repositori ini menyertakan `AGENTS.md` dan `CLAUDE.md` sehingga **Claude Code**, **OpenCode**, **Codex**, dan **Antigravity** semua mengikuti aturan arsitektur yang sama, pedoman Laravel Boost, dan navigasi knowledge graph berdasarkan file.

### Peta Aturan Agen
| File | Diterima Oleh |
|------|--------------|
| `AGENTS.md` | OpenCode, Codex |
| `CLAUDE.md` | Claude Code |

### Setup Satu Kali (per mesin)

```bash
# 1. Install uv (Python package manager)
curl -LsSf https://astral.sh/uv/install.sh | sh
export PATH="$HOME/.local/bin:$PATH"

# 2. Install CLI Graphify (perhatikan huruf 'y' ganda)
uv tool install graphifyy
graphify --version
```

### Daftarkan Skill untuk Semua Agent
Jalankan di dalam direktori root `api-dondu`:
```bash
graphify install
graphify install --platform opencode
graphify install --platform codex
graphify antigravity install
```

### Bangun & Pantau Knowledge Graph
```bash
# Build awal (membuat graphify-out/, diizinkan .gitignore)
graphify .

# Setelah git pull atau pindah branch (incremental, <2 detik, biaya API nol)
graphify update .
```

## Testing

```bash
# Jalankan seluruh suite test
php artisan test --compact

# Jalankan file test tertentu atau filter
php artisan test --compact tests/Feature/AuthTest.php
php artisan test --compact --filter=CampaignTest
php artisan test --compact tests/Feature/ItemDonationTest.php
```

Daftar feature test di `tests/Feature/`:
`AuthTest.php`, `FundraiserVerificationTest.php`, `CampaignTest.php`, `MoneyDonationTest.php`, `WithdrawalTest.php`, `UsageReportTest.php`, `ConversationTest.php`, `AdminQueueTest.php`, `ItemDonationTest.php`, `ItemDonationFilterTest.php`, `ItemCategoryManagementTest.php`.

Test dijalankan terhadap database terisolasi; tidak perlu setup manual `.env` database.

---

## Gaya Kode

```bash
# Cek & perbaiki formatting (jalankan setelah perubahan)
vendor/bin/pint --dirty --format agent
```
