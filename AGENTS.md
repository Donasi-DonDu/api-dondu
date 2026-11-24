<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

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

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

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

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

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
