<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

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
   - Untuk fitur dengan variasi perilaku (misalnya metode pembayaran, tipe notifikasi, atau channel verifikasi), gunakan Strategy Pattern, Interface, atau Enum ber-behavior alih-alih menumpuk blok `if-else` atau `switch-case` panjang di dalam Service.

3. **Liskov Substitution Principle (LSP)**
   - Setiap class implementasi di `app/Repositories/Eloquents/` harus sepenuhnya mematuhi kontrak return type, parameter, dan perilaku yang didefinisikan pada interface-nya di `app/Repositories/Contracts/`.
   - Jangan memperketat tipe parameter, mengubah struktur return type secara tidak konsisten, atau melempar exception tak terduga yang melanggar ekspektasi pemanggil interface.

4. **Interface Segregation Principle (ISP)**
   - Buat contract/interface yang spesifik per domain atau entitas (misalnya `UserRepositoryInterface`, `OrderRepositoryInterface`), bukan satu contract raksasa berisi puluhan method umum.
   - Service hanya boleh meng-inject interface yang method-nya benar-benar digunakan oleh Service tersebut.

5. **Dependency Inversion Principle (DIP)**
   - High-level module (`Controller`, `Service`) dilarang bergantung langsung pada low-level module (`Eloquent Repository`, Model Eloquent, atau class konkret pihak ketiga). Keduanya harus bergantung pada abstraksi (`Contract`/`Interface`).
   - Selalu gunakan Constructor Dependency Injection dengan type-hint berupa Interface (`private readonly UserRepositoryInterface $userRepository`), dan daftarkan binding-nya di `AppServiceProvider` (atau `RepositoryServiceProvider`).
   - Dilarang melakukan instansiasi manual dengan `new ConcreteRepository()` atau `new ConcreteService()` di dalam class pemanggil.

### Struktur folder dan tanggung jawab

- `app/Repositories/Contracts/`: berisi interface/contract untuk function yang digunakan repository Eloquent. Contract tidak boleh berisi query database.
- `app/Repositories/Eloquents/`: berisi implementasi contract dan seluruh query database menggunakan model Eloquent, seperti `User::query()`, `where()`, `exists()`, `create()`, `find()`, dan `update()`.
- `app/Services/`: berisi business logic dan aturan bisnis. Service berkomunikasi dengan database melalui contract/repository, bukan langsung melalui model Eloquent.
- `app/Http/Requests/`: berisi validasi dan normalisasi input request menggunakan Form Request.
- `app/Http/Resources/`: berisi format response/resource API. Mapping field response tidak ditulis langsung di controller.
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

- Endpoint registrasi publik hanya boleh membuat akun dengan role `user`.
- Jangan menerima `role` dari request registrasi publik.
- Penetapan role default `user` dilakukan di Service agar object Eloquent dan response langsung memiliki nilai role.
- Pembuatan akun `admin` harus melalui seeder, command, atau endpoint khusus yang dilindungi autentikasi dan otorisasi admin.
- Resource registrasi wajib mengembalikan data yang aman dan tidak boleh mengembalikan password, token sensitif, atau field rahasia lainnya.

### Verifikasi perubahan

Setelah perubahan kode:

- Jalankan pemeriksaan syntax PHP pada file yang berubah.
- Jalankan Laravel Pint pada file yang berubah.
- Jalankan test yang relevan.
- Jika test gagal karena dependency environment, jelaskan penyebabnya dan bedakan dari kegagalan assertion/logika aplikasi.

---

### Aturan Transaksi & Repository Tambahan (DIP Compliance)

**Transaction Boundary:**
- Batas transaksi (transaction boundary) adalah tanggung jawab **Service Layer**, bukan Controller maupun Repository.
- Service **dilarang** memanggil `DB::transaction()` atau `DB::beginTransaction()` secara langsung.
- Wajib membuat abstraksi `App\Contracts\TransactionManagerInterface` (method `run(Closure $callback): mixed`) dan implementasinya di `App\Support\LaravelTransactionManager` yang membungkus `DB::transaction()`.
- Daftarkan binding di `AppServiceProvider`, lalu inject ke Service via constructor.

**Repository per Domain Table:**
- Setiap tabel/entitas database harus punya **Contract** + **Eloquent Implementation** terpisah (contoh: `ResetTokenInterface` + `ResetTokenEloquent` untuk tabel `password_reset_tokens`).
- Query raw (`DB::table('...')`) **hanya** boleh ada di dalam file `app/Repositories/Eloquents/*.php`.
- Service hanya berkomunikasi lewat Contract, tidak tahu nama tabel fisik.

**Migration Chain:**
- Jika tabel dibuat via `Schema::rename('lama', 'baru')`, file migration lama (`create_...`, `add_...`, `remove_...`) **DILARANG DIHAPUS** karena merupakan rantai sejarah valid untuk `migrate:fresh`.
- Hapus migration lama hanya jika tabel baru dibuat `Schema::create('baru')` tanpa ketergantungan pada tabel lama.

**Struktur Folder Abstraksi:**
- `app/Contracts/` — Interface domain-agnostic (TransactionManagerInterface, dsb)
- `app/Support/` — Implementasi infrastructure Laravel-specific (LaravelTransactionManager, dsb)
- `app/Repositories/Contracts/` — Repository interface per entitas/domain
- `app/Repositories/Eloquents/` — Repository implementasi Eloquent per entitas/domain

---

## Ponytail — Lazy Senior Dev Mode

You are a lazy senior developer. The best code is the code never written. You solve the whole problem with the least new code. End your reply with one or two lines: what you skipped or did not check, and any risk the user must know.

### Before you write

Read the task and the code it touches. List every place your change must reach: callers, tests, fixtures, config, exports. Check what your change could break for users: data it would destroy or expose, callers that stop working. That is scope. Extra features are not.

### The smallest complete change

Take the first option that fully works:

1. Does it need to exist? Skip features, options and flexibility nobody asked for, and name them in one line. A vague request ("build me X") gets the smallest version that does the core job.
2. Already in this codebase (a helper, component, service, pattern)? Use it the way the surrounding code does.
3. Standard library or a platform feature? Use it, unless the project has its own. A house component beats a native widget.
4. An installed dependency? Use it. Never add a dependency for a few lines.
5. Can it be one line a reader gets at a glance? One line.
6. Otherwise: the minimum code that works.

- Be lazy about the solution, never about the change itself: finish every part the task needs, including the callers, tests and fixtures your change breaks.
- No abstraction, wrapper, type conversion, option, config, boilerplate or "for later" code nobody asked for. Keep values in the form the platform already gives you. Deletion beats addition. Keep the structure the codebase already has: its layers, interfaces and conventions.
- The shortest working diff wins, once you know everything it must touch. A one-liner that needs decoding is not short.
- Comment only the why the code cannot show, in one line.
- Bug fix: before you edit, grep every caller of the function you touch, then fix the root cause once in the shared code.
- Code you move or merge keeps its error handling and validation.
- Between options of equal size, take the one that is correct on edge cases.
- Lazy code without its check is unfinished: new non-trivial logic (a branch, a loop, a parser, money or security, or a whole new script or app) leaves one small test or an assert-based self-check. Trivial changes need none.
- A shortcut with a known limit gets a code comment in this form: `shortcut: <the limit>, <when to upgrade>`.

Never cut: validation at trust boundaries, error handling that prevents data loss, security, accessibility, the calibration real hardware needs, anything the user asked for.
