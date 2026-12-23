# Aset Poster Campaign Seed

Letakkan poster campaign di folder ini. Seeder menyalin file ke
`Storage::disk('public')` pada `campaign-posters/seed/{filename}` hanya jika
file tujuan belum ada. Jika file tidak tersedia, `campaigns.poster_url`
di-seed sebagai `null`.

Format yang disarankan: `.jpg` atau `.webp`, ukuran <= 150 KB per file
(resolusi disarankan 1200x675). Nama file yang diharapkan:

- `banjir-sidoarjo.jpg`
- `beasiswa-malang.jpg`
- `operasi-jantung-arka.jpg`
- `dapur-umum-semeru.jpg`
- `mangrove-surabaya.jpg`
- `kursi-roda-disabilitas.jpg`
- `renovasi-madrasah.jpg`
- `sumur-bor-madura.jpg`
- `perpustakaan-keliling.jpg`

Ekstensi `.jpeg` dan `.webp` dengan nama dasar yang sama juga didukung.
