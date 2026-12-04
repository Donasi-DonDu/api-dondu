## graphify (Highest Priority for Codebase Exploration)

This project has a knowledge graph at `graphify-out/graph.json` (`graphify` is installed globally at `~/.local/bin/graphify`, NOT in `vendor/bin/`; `graphify-out/` is in `.gitignore`, so do not run `ls`, `Glob`, or `Grep` to verify them—execute `graphify` CLI commands directly).

Rules:
- When `graphify-out/graph.json` exists, ALWAYS run `graphify query "<question>"` via Bash BEFORE your first grep, search, or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. Read raw files only for lines the graph or an earlier read already located.
- Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the `.md` need not be opened.
- If `graphify-out/wiki/index.md` exists, use it for broad navigation instead of raw source browsing.
- Read `graphify-out/GRAPH_REPORT.md` only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code files, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed `graphify-out/graph.json` is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a pure **REST API Backend** built with Laravel 12 running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods in English. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to the approved layered directory structure defined in **Project Architecture Rules**; don't create other new base folders without approval.
- Do not change the application's dependencies without approval.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for API base URLs when needed.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker & Database Safety (STRICT — ALL AGENTS)
- **Testing Database Only:** All agents may ONLY access and operate on the isolated **testing database** (`.env.testing` / `phpunit.xml` testing connection). Agents are strictly forbidden from connecting to, reading, writing, or modifying the main PostgreSQL database (`.env` / `pgsql` / Supabase) by any means.
- NEVER run `php artisan tinker` (including `--execute`) for any reason.
- NEVER run `php artisan migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, or any command/query that drops, resets, truncates, migrates, seeds, or alters tables on the main PostgreSQL database (`.env` / `pgsql` / Supabase). If such an operation is needed on the main database, instruct the user to run it manually.
- NEVER run factories, seeders, migrations, or any SQL queries against the default `.env` database (PostgreSQL/Supabase).
- NEVER run `php artisan test` or any test using Laravel `RefreshDatabase` until the active testing connection is verified to be an isolated disposable testing database. Do not rely on `APP_ENV=testing` alone; confirm that `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PORT` cannot point to the default `.env` PostgreSQL/Supabase database.
- Before running any test that can migrate, refresh, truncate, seed, or write data, inspect the resolved testing database configuration. If `.env.testing` is missing or the connection is uncertain, stop and ask the user to configure an isolated test database; never run the test as a probe.
- Treat Laravel test helpers that internally invoke database refreshes (including `RefreshDatabase`) as destructive database operations. Never execute them against the main PostgreSQL database or any database containing user data.
- For debugging or verification, ALWAYS use PHPUnit (`php artisan test --compact --filter=...`) against the isolated testing database only.

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks (with array shape type definitions) over inline comments. Only add single-line inline comments for exceptionally complex logic or unavoidable shortcuts (`shortcut: <the limit>, <when to upgrade>`).

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources (`JsonResource`) and API versioning unless existing API routes do not, then you should follow existing application convention.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

## Application Context & Business Flows (DonDu)

### Project Scope & Boundaries (Aligned with Proposal HT-PROJ-002)

- **Project Name:** DonDu (Money & Goods Donation Platform).
- **Architecture Scope:** Repositori ini adalah **REST API Backend murni** (*decoupled* dari frontend Vite/React/TypeScript). Dilarang membuat file view Blade, komponen frontend, atau menjalankan perintah bundling Vite/NPM.
- **Authentication & Response Standard:**
  - Autentikasi menggunakan **Laravel Sanctum** (*Personal Access Token* via header `Authorization: Bearer <token>`).
  - Seluruh respons API wajib menggunakan envelope seragam: `{ "code": 200, "status": "success"|"error", "message": "...", "data": ... }` (tambahkan field `pagination` bila endpoint mengembalikan daftar berhalaman).
- **Language Convention:** Dokumentasi boleh berbahasa Indonesia, tetapi **seluruh identifier kode** (nama class, method, variabel, kolom database, route, enum key, dan nilai status) **wajib menggunakan bahasa Inggris** (*snake_case* untuk nilai status/kolom).
- **Donation Mechanisms:** Kampanye mendukung pilihan `donation_type`: `money`, `item`, atau `both`:
  1. **Money Donation (`money`):** Donasi dana dengan `transaction_code`, metode pembayaran, dan pencatatan status.
  2. **Goods/Item Donation (`item`):** Fitur utama pembeda DonDu. Penggalang dana mendefinisikan **kebutuhan barang terstruktur** (nama barang, kategori, target jumlah, satuan, spesifikasi, kondisi yang diterima) beserta **lokasi penyerahan barang** (alamat, jam operasional, kontak PIC). Pendonasi memilih kebutuhan barang, jumlah, dan lokasi penyerahan, lalu progress pemenuhan barang dihitung otomatis.
- **MVP Simulation Boundary (Proposal Bab 2.5):**
  - Sistem dikembangkan sebagai MVP untuk demonstrasi dan pengujian konsep dengan data simulasi.
  - Integrasi produksi dengan payment gateway, perbankan, e-wallet, atau logistik pihak ketiga **bukan fokus utama MVP**. Endpoint webhook pembayaran (`POST /api/webhooks/payment-gateway`) tetap disediakan untuk simulasi (*mock callback*) dan pencatatan audit pada `payment_logs`.
- **Static Pages vs Dynamic Data:** Konten statis murni (copywriting FAQ/panduan) ditangani frontend. Backend hanya menyediakan data dinamis untuk landing page (kampanye berlangsung/terbaru) serta data master (kategori kampanye, kategori barang, dan lokasi posko).

### Core Domain Entities (16 ERD Entities)

1. `users`
2. `fundraiser_applications`
3. `campaign_categories`
4. `campaigns` (termasuk struktur kebutuhan barang `item_requirements` dan lokasi penyerahan)
5. `bookmarks`
6. `campaign_questions` (Q&A publik antara pendonasi dan penggalang dana)
7. `withdrawals`
8. `usage_reports` (mencakup laporan penggunaan dana `money` dan laporan penyaluran/penerimaan barang `item`)
9. `locations`
10. `item_categories`
11. `item_donations`
12. `item_donation_locations`
13. `item_images`
14. `item_claims` *(entitas ERD untuk klaim penerima manfaat)*
15. `money_donations`
16. `payment_logs`

### System Roles & Access Boundaries

Sistem **hanya memiliki dua nilai `role`** pada tabel `users`, yaitu `user` dan `admin` (jangan membuat role ketiga seperti `campaigner` atau `fundraiser`):

1. **Guest (Unauthenticated):**
   - Mengakses ringkasan landing page, data master (kategori & lokasi posko), katalog kampanye (`active`), pencarian, dan filter (kategori, jenis donasi).
   - Melihat detail kampanye lengkap: profil penggalang, target & progress dana, **daftar kebutuhan barang terstruktur beserta target & progress barang**, lokasi penyerahan, log transparansi (pencairan & laporan penggunaan), serta daftar **Q&A**.

2. **`role: user` (Dapat Berperan sebagai Pendonasi sekaligus Penggalang Dana):**
   - **Sebagai Pendonasi (Langsung setelah registrasi & login Sanctum):**
     - Mengelola profil akun, kata sandi, dan *bookmark* kampanye.
     - Mengajukan pertanyaan pada fitur **Q&A** di halaman detail kampanye.
     - Melakukan transaksi **Donasi Uang** maupun **Donasi Barang** (memilih kebutuhan barang spesifik, jumlah, dan lokasi penyerahan), serta memantau status dan riwayat donasinya.
     - Mengajukan dan memantau klaim barang (`item_claims`) jika fitur klaim diaktifkan.
   - **Sebagai Penggalang Dana (Setelah pengajuan verifikasi KYC penggalang berstatus `approved`, tanpa mengubah `role = 'user'`):**
     - Membuat kampanye baru (termasuk `draft` / preview), menentukan `donation_type` (`money`, `item`, `both`), mengatur **kebutuhan barang terstruktur** dan **lokasi penyerahan barang**, serta merevisi kampanye jika berstatus `revision_needed`.
     - Memantau donasi uang masuk, donasi barang masuk, dan progress pemenuhan kebutuhan barang.
     - Menjawab pertanyaan **Q&A** dari calon pendonasi pada kampanye miliknya.
     - Mengonfirmasi penerimaan barang di lokasi penyerahan (`received`) dan memverifikasi klaim barang.
     - Mengajukan pencairan dana (`withdrawals`) serta menyusun **laporan penggunaan dana** (`money`) dan **laporan penerimaan/penyaluran barang** (`item`) beserta bukti pendukung.

3. **`role: admin` (Verifikator & Pengelola Platform):**
   - Mengakses dashboard metrik platform dan antrean verifikasi.
   - Melihat daftar dan mengelola akun pengguna (`active` / `inactive`).
   - Melihat antrean dan memverifikasi pengajuan KYC penggalang dana (`approved`, `revision_needed`, `rejected` + `admin_note`).
   - Melihat antrean dan memverifikasi pengajuan kampanye (`active`, `revision_needed`, `rejected` + `admin_note`).
   - Mengelola master data kategori kampanye, kategori barang, dan lokasi posko utama.
   - Memantau transaksi donasi uang, donasi barang, audit `payment_logs`, dan transparansi laporan penggunaan.
   - Melihat antrean dan memverifikasi pencairan dana (`disbursed` / `rejected` + bukti transfer).
   - Mengelola notifikasi sistem dan pengaturan konfigurasi platform.

### Core Business Flows & State Transitions

1. **Alur Donasi Uang (`money_donations`):**
   - `User Pilih Kampanye Aktif & Nominal + Metode Pembayaran` → `Buat Transaksi (payment_status: pending)` → `Validasi Webhook / Simulasi Pembayaran`:
     - Jika `paid`: simpan log ke `payment_logs`, ubah `payment_status` menjadi `paid`, dan tambah `collected_amount` serta `donor_count` pada kampanye secara atomik via `TransactionManagerInterface`.
     - Jika `failed` / `expired`: ubah status transaksi tanpa mengubah saldo kampanye.

2. **Alur Donasi Barang (`item_donations` & `item_donation_locations`):**
   - `User Pilih Kampanye Aktif` → `Pilih Kebutuhan Barang Spesifik (requirement_id), Jumlah, Kondisi & Lokasi Penyerahan` → `Konfirmasi Donasi Barang (status: scheduled, receive_status: waiting_delivery)` → `Penggalang Konfirmasi Penerimaan Barang (receive_status: received)`:
     - Saat dikonfirmasi `received`, perbarui `collected_quantity` pada kebutuhan barang terkait secara atomik agar progress barang langsung terbarui.

3. **Alur Pengajuan Penggalang Dana (`fundraiser_applications`):**
   - `User (role: user) Isi Data Diri, NIK, Foto KTP, Rekening & Setujui S&K (status: pending_verification)` → `Admin Verifikasi`:
     - `approved`: user mendapatkan hak akses fundraiser (`is_fundraiser = true`, `role` tetap `user`).
     - `revision_needed`: dikembalikan dengan `admin_note` agar user dapat memperbarui pengajuan.
     - `rejected`: pengajuan ditolak beserta `admin_note`.

4. **Alur Pembuatan, Preview & Publikasi Kampanye (`campaigns`):**
   - `Verified User Buat Kampanye + Kebutuhan Uang/Barang + Lokasi Penyerahan (status: draft / pending_verification)` → `Admin Verifikasi`:
     - `active`: kampanye dipublikasikan ke katalog publik.
     - `revision_needed`: penggalang dana dapat mengedit kampanye lalu mengajukan ulang.
     - `rejected`: kampanye ditolak beserta `admin_note`.

5. **Alur Q&A Kampanye (`campaign_questions`):**
   - `Authenticated User Kirim Pertanyaan pada Kampanye Aktif` → `Penggalang Dana Pemilik Kampanye Kirim Jawaban Resmi` → `Tampil pada Detail Kampanye Publik`.

6. **Alur Pencairan Dana & Pelaporan Transparansi (`withdrawals` & `usage_reports`):**
   - `Verified User Ajukan Pencairan (amount <= remaining_balance) + Tujuan Penggunaan (status: pending)` → `Admin Verifikasi`:
     - `disbursed`: dana dicairkan dengan `transfer_reference` & `transfer_proof_url`, sisa dana kampanye berkurang secara atomik.
     - `rejected`: pengajuan ditolak beserta catatan admin.
   - `Verified User Unggah Laporan Penggunaan Dana (report_type: money) & Laporan Donasi Barang (report_type: item)` → `Ditampilkan di Transparansi Publik & Diaudit Admin`.

## Project Architecture Rules

Semua agent AI yang mengubah kode aplikasi wajib mengikuti aturan layering dan prinsip SOLID berikut.

### Prinsip SOLID (Wajib Diterapkan)

Setiap penambahan atau perubahan class, method, maupun relasi antar-layer harus mematuhi kelima prinsip berikut:

1. **Single Responsibility Principle (SRP)**
   - Setiap class hanya boleh memiliki satu alasan untuk berubah sesuai tanggung jawab layernya:
     - **Form Request**: khusus validasi dan normalisasi input.
     - **Controller**: khusus orkestrasi alur HTTP (terima request → panggil service → kembalikan resource/response).
     - **Service**: khusus business logic dan aturan domain.
     - **Repository**: khusus akses dan persistensi data (query Eloquent).
     - **Resource**: khusus transformasi/serialisasi data response JSON.
   - Jangan menggabungkan beberapa proses bisnis yang tidak berkaitan dalam satu method Service yang gemuk (*fat service*). Pecah menjadi private helper method atau Service terpisah yang fokus.

2. **Open/Closed Principle (OCP)**
   - Kode harus terbuka untuk ekstensi, tetapi tertutup untuk modifikasi besar-besaran pada logic inti yang sudah stabil.
   - Untuk fitur dengan variasi perilaku (misalnya metode pembayaran, jenis donasi uang/barang, tipe notifikasi, atau channel verifikasi), gunakan Strategy Pattern, Interface, atau Enum ber-behavior alih-alih menumpuk blok `if-else` atau `switch-case` panjang di dalam Service.

3. **Liskov Substitution Principle (LSP)**
   - Setiap class implementasi di `app/Repositories/Eloquents/` harus sepenuhnya mematuhi kontrak return type, parameter, dan perilaku yang didefinisikan pada interface-nya di `app/Repositories/Contracts/`.
   - Jangan memperketat tipe parameter, mengubah struktur return type secara tidak konsisten, atau melempar exception tak terduga yang melanggar ekspektasi pemanggil interface.

4. **Interface Segregation Principle (ISP)**
   - Buat contract/interface yang spesifik per domain atau entitas (misalnya `UserRepositoryInterface`, `CampaignRepositoryInterface`, `DonationRepositoryInterface`), bukan satu contract raksasa berisi puluhan method umum.
   - Service hanya boleh meng-inject interface yang method-nya benar-benar digunakan oleh Service tersebut.

5. **Dependency Inversion Principle (DIP)**
   - High-level module (`Controller`, `Service`) dilarang bergantung langsung pada low-level module (`Eloquent Repository`, Model Eloquent, atau class konkret pihak ketiga). Keduanya harus bergantung pada abstraksi (`Contract`/`Interface`).
   - Selalu gunakan Constructor Dependency Injection dengan type-hint berupa Interface (`private readonly UserRepositoryInterface $userRepository`), dan daftarkan binding-nya di `AppServiceProvider` (atau `RepositoryServiceProvider`).
   - Dilarang melakukan instansiasi manual dengan `new ConcreteRepository()` atau `new ConcreteService()` di dalam class pemanggil.

### Struktur folder dan tanggung jawab

- `app/Contracts/`: berisi interface domain-agnostic (seperti `TransactionManagerInterface`).
- `app/Support/`: berisi implementasi infrastructure Laravel-specific (seperti `LaravelTransactionManager`).
- `app/Repositories/Contracts/`: berisi interface/contract untuk function yang digunakan repository Eloquent per entitas/domain. Contract tidak boleh berisi query database.
- `app/Repositories/Eloquents/`: berisi implementasi contract dan seluruh query database menggunakan model Eloquent (`User::query()`, `where()`, `exists()`, `create()`, `find()`, `update()`) maupun query raw (`DB::table('...')`).
- `app/Services/`: berisi business logic dan aturan bisnis. Service berkomunikasi dengan database melalui contract/repository, bukan langsung melalui model Eloquent.
- `app/Http/Requests/`: berisi validasi dan normalisasi input request menggunakan Form Request.
- `app/Http/Resources/`: berisi format response/resource API (`JsonResource`). Mapping field response tidak ditulis langsung di controller.
- `app/Helpers/`: berisi constant dan message yang digunakan controller atau validation. Hindari hard-code message di controller.
- `app/Http/Controllers/`: hanya mengatur alur request: menerima Form Request, memanggil Service, lalu mengembalikan response/resource.

Jangan membuat folder `app/Responses/` untuk response API. Gunakan `app/Http/Resources/` dan Laravel `JsonResource`.

### Aturan implementasi

- Jangan menulis query database langsung di controller, service, request, resource, atau helper.
- Jangan memanggil `Model::create()`, `Model::query()`, `where()`, atau query Eloquent lainnya dari controller/service. Letakkan di `app/Repositories/Eloquents/`.
- Setiap function repository yang dipakai service harus dideklarasikan terlebih dahulu pada contract terkait di `app/Repositories/Contracts/`.
- Bind contract ke implementasinya di `AppServiceProvider` atau provider yang sesuai.
- Controller tidak boleh menyusun mapping data response seperti `id`, `name`, `email`, dan sebagainya secara langsung. Gunakan Resource.
- Message sukses, error, dan message validasi harus didefinisikan di `app/Helpers/`, bukan hard-code di controller.
- Gunakan dependency injection untuk Service dan Contract. `readonly` boleh digunakan untuk dependency yang tidak boleh diganti setelah constructor.
- `__invoke()` boleh digunakan untuk controller dengan satu action. Jika menggunakan method bernama seperti `register()`, route harus menunjuk method tersebut secara eksplisit.
- **Gunakan `use` import statement untuk class/model, jangan gunakan inline FQCN** (contoh: gunakan `use App\Models\User;` lalu `new User()`, bukan `new \App\Models\User()`).

### Aturan registrasi dan role

- Sistem hanya mengenal dua role: `user` dan `admin`.
- Endpoint registrasi publik hanya boleh membuat akun dengan `role = 'user'`.
- Jangan menerima `role` dari request registrasi publik.
- Penetapan role default `user` dilakukan di Service agar object Eloquent dan response langsung memiliki nilai role.
- Status sebagai penggalang dana ditentukan oleh status verifikasi pengajuan KYC penggalang (`approved`), bukan dengan mengubah kolom `role` pada tabel `users`.
- Pembuatan akun `admin` harus melalui seeder, command, atau endpoint khusus yang dilindungi autentikasi dan otorisasi admin.
- Resource registrasi wajib mengembalikan data yang aman dan tidak boleh mengembalikan password, token sensitif, atau field rahasia lainnya.

### Aturan Transaksi & Migration (DIP Compliance)

- **Transaction Boundary:**
  - Batas transaksi adalah tanggung jawab **Service Layer**, bukan Controller maupun Repository.
  - Service **dilarang** memanggil `DB::transaction()` atau `DB::beginTransaction()` secara langsung.
  - Wajib menggunakan `App\Contracts\TransactionManagerInterface` (`run(Closure $callback): mixed`) yang diimplementasikan oleh `App\Support\LaravelTransactionManager` dan di-inject via constructor.
- **Migration Chain:**
  - Jika tabel dibuat via `Schema::rename('lama', 'baru')`, file migration lama (`create_...`, `add_...`, `remove_...`) **DILARANG DIHAPUS** karena merupakan rantai sejarah valid untuk `migrate:fresh`.
  - Hapus migration lama hanya jika tabel baru dibuat `Schema::create('baru')` tanpa ketergantungan pada tabel lama.

### Verifikasi perubahan

Setelah perubahan kode:

- Jalankan pemeriksaan syntax PHP (`php -l`) pada file yang berubah.
- Jalankan Laravel Pint (`vendor/bin/pint --dirty --format agent`) pada file yang berubah.
- Jalankan test yang relevan (`php artisan test --compact`).
- Jika test gagal karena dependency environment, jelaskan penyebabnya dan bedakan dari kegagalan assertion/logika aplikasi.

## Ponytail — Execution Discipline (Scoped to Architecture Rules)

Solve the task with the smallest complete diff while strictly obeying all layering, SOLID, and PHPDoc rules defined in **Project Architecture Rules** above. End your reply with one or two lines: what you skipped or did not check, and any risk the user must know.

### Before you write

Read the task and the code it touches. List every place your change must reach: callers, tests, fixtures, config, exports. Check what your change could break for users: data it would destroy or expose, callers that stop working. That is scope. Extra features are not.

### The smallest complete change

Take the first option that fully works:

1. **Does it need to exist?** Skip unrequested features, options, and "for later" flexibility, and name them in one line. A vague request ("build me X") gets the smallest version that does the core job.
2. **Use what already exists:** Reuse existing helpers, services, repository methods, and patterns in the codebase. Use standard library/Laravel features and installed dependencies; never add a dependency for a few lines.
3. **Keep mandatory architecture intact:** Do **not** skip required layer abstractions (`FormRequest`, `Service`, `Repository Contract + Eloquent`, `TransactionManagerInterface`, `JsonResource`). Avoid unnecessary extra wrappers/abstractions beyond those required architectural layers.
4. **Shortest clear diff:** Finish every part the task needs (including callers, bindings, and tests). Keep values in the form the platform already gives you.
5. **Bug fixes:** Before editing, grep every caller of the function you touch, then fix the root cause once in the shared code. Preserve error handling and validation when moving/merging code.
6. **Edge cases & verification:** Between options of equal size, pick the one safe on edge cases. Any non-trivial logic (branches, loops, money/donation calculations, security/auth) requires a focused test.

Never cut: validation at trust boundaries, error handling that prevents data loss, security/authorization checks, or anything the user asked for.
