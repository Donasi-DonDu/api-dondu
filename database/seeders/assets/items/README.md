# Aset Gambar Item Donation Seed

Letakkan gambar item di folder ini. Seeder menyalin file ke
`Storage::disk('public')` pada `item-images/seed/{filename}` hanya jika
file tujuan belum ada. Jika file tidak tersedia, baris `item_images` untuk
file tersebut dilewati (tidak membuat URL mati).

Format yang disarankan: `.jpg` atau `.webp`, ukuran <= 150 KB per file
(resolusi disarankan 800x600). Nama file yang diharapkan:

- `mie-instan-beras-1.jpg`
- `mie-instan-beras-2.jpg`
- `jaket-kaos-1.jpg`
- `jaket-kaos-2.jpg`
- `tas-buku-1.jpg`
- `tas-buku-2.jpg`
- `mukena-sajadah-1.jpg`
- `kipas-angin-1.jpg`
- `kipas-angin-2.jpg`
- `seragam-sd-1.jpg`
- `selimut-bayi-1.jpg`
- `kompor-portable-1.jpg`
- `kemeja-sobek-1.jpg`

Ekstensi `.jpeg` dan `.webp` dengan nama dasar yang sama juga didukung.
