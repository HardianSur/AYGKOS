# Proposal

## Why

Pencarian publik (M3.2), verifikasi Admin (M3.1), dan landing page baru butuh data yang cukup besar dan beragam untuk bisa dinilai: satu kost tidak memperlihatkan apa pun tentang N+1, filter status, hitungan kamar tersedia, atau tata letak kartu saat daftar penuh. Pengelolaan tipe kamar masih dikerjakan anggota lain (change `owner-manage-room-types`), jadi belum ada cara membuat 1500 tipe kamar lewat antarmuka. Dibutuhkan seeder yang mengisi basis data dengan volume realistis sekali jalan, tanpa membebani `migrate:fresh --seed`.

## What Changes

- Seeder baru `DemoDataSeeder` yang hanya dipanggil eksplisit (`php artisan db:seed --class=DemoDataSeeder`), tidak dirangkai ke `DatabaseSeeder`.
- Mengisi 500 akun Pemilik Kost aktif dan terverifikasi WhatsApp, 700 kost, dan 1500 tipe kamar beserta foto, dokumen izin, fasilitas, peraturan, dan spesifikasi.
- 11 kost khusus di sekitar Satu University (Jalan BKR, Ancol, Regol, Kota Bandung) pada koordinat jalan permukiman nyata dalam radius ±1 km.
- Kota lain hanya kota yang ditampilkan landing page: Bandung, Jakarta, Surabaya, Yogyakarta, Bekasi, Semarang, Medan, Denpasar, dan Jatinangor, masing-masing dengan titik jangkar kecamatan nyata di sekitar titik itu.
- Status kost dan tipe kamar sengaja bervariasi (`disetujui`, `menunggu_verifikasi`, `nonaktif`, `ditolak`, `ditangguhkan`, terhapus lunak) agar filter publik punya data uji nyata.
- Aset biner disimpan sekali di `database/seeders/assets/`: 12 foto WebP dan satu `seederdoc.pdf`. Storage hanya menerima satu salinan per berkas; seluruh baris `photos` dan `kost_documents` menunjuk path yang sama.
- Seeder bersih-bersih dulu baris bertanda domain `@demo.aygkos.test` sebelum mengisi, sehingga aman dijalankan berulang dan tidak menyentuh data non-demo.
- `docs/ROADMAP.md` mencatat seeder ini sebagai perkakas pengembangan M3.2.

## Capabilities

### New Capabilities

- `platform/demo-data-seeder`: perilaku data demo yang bisa diandalkan — pemanggilan eksplisit dan idempoten, jumlah baris yang dijanjikan, distribusi status yang mencakup seluruh filter publik, koordinat yang jatuh di permukiman nyata per kota, klaster Satu University, dan penggunaan satu berkas fisik per aset.

### Modified Capabilities

Tidak ada. Seeder tidak mengubah aturan tampil publik, aturan verifikasi, maupun skema; ia hanya mengisi data yang sudah diatur `domain/kost-catalog`, `domain/identity-accounts`, dan `platform/file-storage`.

## Impact

- Berkas baru: `database/seeders/DemoDataSeeder.php`, kelas data `database/seeders/DemoData/CityAnchors.php` dan `database/seeders/DemoData/KostTemplate.php` (PHP, bukan JSON), `database/seeders/assets/*.webp` dan `database/seeders/assets/seederdoc.pdf`.
- Tidak ada migrasi, tidak ada perubahan skema, tidak ada dependensi composer/npm baru.
- Tidak menyentuh `DatabaseSeeder`, `composer setup`, `phpunit.xml`, maupun pipeline CI: seeder demo tidak pernah jalan otomatis di tes atau instalasi baru.
- Bergantung pada `docs/AYGKOS Kost Landing Page/public/images/*.jpg` sebagai sumber 12 foto; change `public-landing-page` menghapus folder itu, sehingga aset seeder harus dikonversi dan di-commit lebih dulu.
- `docs/ROADMAP.md` bertambah satu catatan perkakas; `docs/ERD/erd.md` dan `docs/FunctionalRequirment/functional_requirment.md` tidak berubah.