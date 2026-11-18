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

Semua agent AI yang mengubah kode aplikasi wajib mengikuti aturan layering berikut.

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
