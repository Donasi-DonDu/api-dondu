# 📦 [DonDu] - Backend API

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)

RESTful API service untuk platform donasi uang dan barang layak pakai. Menangani manajemen otentikasi multi-role, validasi inventaris barang, integrasi payment gateway, dan pencatatan riwayat transaksi keuangan.

---

## 🛠️ Tech Stack & Requirements

* **Language & Framework:** PHP 8.3+ / Laravel 11
* **Database:** MySQL 8.0+
* **Authentication:** Laravel Sanctum
* **Payment Gateway:** Midtrans (Snap / Core API Sandbox)
* **API Documentation:** Postman Collection / Swagger

---

## 🚀 Setup & Local Installation

1. **Clone repository:**
   ```bash
   git clone https://github.com/projectdondu-humma/api-dondu.git
   cd api-dondu
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Setup environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database (`DB_*`) dan kredensial Midtrans di dalam file `.env`.

4. **Migrasi & Seeding database:**
   ```bash
   php artisan migrate --seed
   ```

5. **Jalankan server lokal:**
   ```bash
   php artisan serve
   ```

---

## 🤖 Setup AI Coding Assistant & Graphify (Lintas OS — Anti-Error)

Repositori ini menggunakan `AGENTS.md`, `CLAUDE.md`, dan `.agents/` agar seluruh AI agent (**Claude Code**, **OpenCode**, **Codex CLI**, dan **Antigravity**) mematuhi aturan arsitektur SOLID, Laravel Boost, serta navigasi kode berbasis *knowledge graph* secara seragam dan hemat token.

### Pemetaan File Aturan per Agen
* **`AGENTS.md`** $\rightarrow$ Dibaca otomatis oleh **OpenCode** dan **Codex CLI**.
* **`CLAUDE.md`** $\rightarrow$ Dibaca otomatis oleh **Claude Code**.
* **`.agents/rules/graphify.md` & `.agents/workflows/graphify.md`** $\rightarrow$ Dibaca otomatis oleh **Antigravity**.

### Tahap 1: Persiapan Terminal
* **Windows:** Gunakan **Git Bash** (bukan CMD/PowerShell standar) agar seluruh perintah shell berjalan 100% identik dengan Linux/macOS.
* **Linux / macOS:** Buka terminal standar dan pastikan posisi berada di root folder `api-dondu`.

### Tahap 2: Instalasi `uv` & Graphify CLI (Sekali per Komputer)
Jalankan perintah berikut secara berurutan:
```bash
# 1. Pasang uv (package manager Python)
curl -LsSf https://astral.sh/uv/install.sh | sh

# 2. Muat ulang PATH tanpa perlu menutup terminal
export PATH="$HOME/.local/bin:$PATH"

# 3. Instal paket Graphify (perhatikan huruf 'y' ganda pada graphifyy)
uv tool install graphifyy

# 4. Pastikan perintah dikenali sistem
graphify --version
```

### Tahap 3: Daftarkan Skill CLI ke Semua AI Agent
Jalankan perintah berikut di dalam root folder `api-dondu`:
```bash
graphify install
graphify install --platform opencode
graphify install --platform codex
graphify antigravity install
```

### Tahap 4: Bangun Peta Kode (*Knowledge Graph*) Lokal
Bangun graf lokal proyek (folder `graphify-out/` otomatis masuk ke `.gitignore` agar bebas *merge conflict*):
```bash
graphify .
```

### Tahap 5: Aturan Rutin Saat Bekerja
* **Setelah `git pull` atau pindah branch (`git checkout`):** Selalu perbarui graf secara inkremental (1–2 detik, tanpa biaya API):
  ```bash
  graphify update .
  ```
* **Saat menggunakan OpenCode:** Pastikan mode di pojok kiri bawah berada di **`Build`** (tekan `Tab` jika masih tertulis `Plan`) atau jalankan `/clear` setiap kali memulai topik baru.