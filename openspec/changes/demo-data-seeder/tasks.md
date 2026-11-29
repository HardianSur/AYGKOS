# Tasks

## 1. Aset seeder

- [x] 1.1 Buat `database/seeders/assets/` lalu konversi 12 foto kost dari `docs/AYGKOS Kost Landing Page/public/images/` (`bdg-*.jpg` 4, `bks-*.jpg` 4, `jtn-*.jpg` 4) dengan `magick <src> -resize 1200x\> -quality 80 database/seeders/assets/<nama>.webp`. Verifikasi: `ls database/seeders/assets/*.webp | wc -l` = 12 dan tiap berkas < 120 KB.
- [x] 1.2 Salin `storage/app/private/kost-documents/seederdoc.pdf` ke `database/seeders/assets/seederdoc.pdf`. Verifikasi: `cmp` kedua berkas lolos.
- [x] 1.3 Pastikan `database/seeders/assets/` tidak dikecualikan git. Verifikasi: `git check-ignore -v database/seeders/assets/kost-01.webp` tidak mengeluarkan apa pun dan `git status --short database/seeders/assets` menampilkan berkas baru.

## 2. Data kota dan koordinat

- [x] 2.1 Tulis `database/seeders/DemoData/CityAnchors.php` (`final class`, `all()` dan `cluster()`, docblock array-shape) berisi jangkar 9 kota dari `design.md` (Bandung, Jakarta, Surabaya, Yogyakarta, Bekasi, Semarang, Medan, Denpasar, Jatinangor) beserta nama jalan tiap jangkar, dan 11 titik klaster Satu University. Tidak ada berkas `.json`. Verifikasi: `php artisan tinker --execute="var_dump(count(\Database\Seeders\DemoData\CityAnchors::all()));"` mencetak 9 dan `vendor/bin/phpstan analyse database/seeders/DemoData/CityAnchors.php` tanpa galat tipe.
- [x] 2.2 Verifikasi semua jangkar dan 11 titik klaster berada di wilayah yang dinyatakan dengan pemeriksaan haversine sekali jalan. Verifikasi: skrip pemeriksa mencetak jarak tiap titik klaster < 1000 m dari `-6.93829, 107.61635`, dan tidak ada jangkar yang jatuh di luar kotak batas kotanya.
- [x] 2.3 Tulis `database/seeders/DemoData/KostTemplate.php`: daftar nama kost, nama jalan per jangkar, deskripsi, dan angka distribusi (500/700/1500, per kota, per status). Verifikasi: `vendor/bin/phpstan analyse database/seeders/DemoData/` tanpa galat tipe.

## 3. Kerangka seeder

- [x] 3.1 Tulis `database/seeders/DemoDataSeeder.php` kerangka: konstanta volume (500/700/1500), `run()` memanggil `purge()`, `copyAssets()`, lalu satu `DB::transaction()`. Verifikasi: `php artisan db:seed --class=DemoDataSeeder` berjalan tanpa galat pada basis data yang sudah dimigrasi.
- [x] 3.2 Implementasikan `purge()`: `forceDelete()` kost milik pengguna berdomain `@demo.aygkos.test`, lalu hapus pengguna tersebut. Verifikasi: menjalankan seeder dua kali berturut-turut menyisakan jumlah pengguna demo yang sama.
- [x] 3.3 Implementasikan `copyAssets()`: salin tiap WebP ke `storage/app/public/kosts/demo/` dan PDF ke `storage/app/private/kost-documents/`, hanya bila `Storage::disk(...)->exists()` bernilai salah. Verifikasi: menjalankan seeder dua kali tidak menambah jumlah berkas di kedua direktori.

## 4. Pengguna dan kost

- [x] 4.1 Buat 500 akun `pemilik_kost` lewat `UserFactory` dengan `role_id` peran `pemilik_kost`, `is_active` (8 di antaranya `false`), `whatsapp_number` unik, `whatsapp_verified_at`, dan surel `@demo.aygkos.test`. Verifikasi: kueri hitung mengembalikan 500 baris dan tidak ada `whatsapp_number` ganda.
- [x] 4.2 Buat 700 baris `kosts` dengan batch `insert()` memakai `Str::uuid7()` di memori: distribusi per kota dari `design.md`, `type` bervariasi, status `disetujui`/`menunggu_verifikasi`/`nonaktif`/`ditolak`/`ditangguhkan`, `status_reason` terisi untuk dua status terakhir, `reviewed_by`/`reviewed_at` terisi untuk status yang sudah ditinjau, 5 baris ber-`deleted_at`, dan `verification_document_path` menunjuk PDF demo. Verifikasi: kueri hitung per status mengembalikan 620/40/20/12/8/5.
- [x] 4.3 Sisipkan 11 kost klaster Satu University pada koordinat terverifikasi, `city = 'Bandung'`, `status = 'disetujui'`, alamat memakai nama jalan nyata. Verifikasi: kueri radius 1 km dari `-6.93829, 107.61635` mengembalikan tepat 11 kost.
- [x] 4.4 Tulis pivot `kost_facilities` (hanya fasilitas `scope = 'umum'`, 4-7 per kost) dan `kost_rules` (2-5 per kost) untuk seluruh kost demo. Verifikasi: setiap kost demo punya ≥1 fasilitas dan ≥1 peraturan, dan tidak ada baris yang menempelkan fasilitas `scope = 'kamar'`.

## 5. Tipe kamar

- [x] 5.1 Buat 1500 baris `room_types` batch: 600 kost × 2 tipe, 100 kost × 3 tipe, `price_per_month > 0`, `total_rooms > 0`, `0 <= available_rooms <= total_rooms`, 120 baris `nonaktif`, nama unik per kost. Verifikasi: kueri hitung mengembalikan 1500 baris dan tidak ada pelanggaran CHECK saat insert.
- [x] 5.2 Tulis pivot `room_type_facilities` (fasilitas `kamar`), `room_type_rules`, dan `room_type_specifications` (nilai `boolean` ditulis `"1"`/`"0"`, `number` sebagai string). Verifikasi: sampel tipe kamar menampilkan ≥1 fasilitas, ≥1 peraturan, dan ≥1 spesifikasi; kolom `value` semua `string`.

## 6. Foto dan dokumen

- [x] 6.1 Tulis 700 baris `photos` kategori `bangunan` (satu `is_primary = true` per kost, `room_type_id` null) dan 1500 baris `photos` kategori `kamar` (satu `is_primary = true` per tipe, `room_type_id` terisi), semuanya `photo_path` menunjuk ke 12 berkas WebP demo. Verifikasi: indeks unik parsial tidak menolak insert, dan jumlah path berbeda pada tabel `photos` demo = 12.
- [x] 6.2 Tulis `kost_documents` tipe `nib` dan `surat_pernyataan` untuk setiap kost demo, `file_path` menunjuk PDF demo. Verifikasi: setiap kost punya dua dokumen dan jumlah `file_path` berbeda = 1.

## 7. Pemeriksaan menyeluruh

- [x] 7.1 Jalankan `php artisan migrate:fresh --seed` pada basis data uji lalu pastikan tidak ada pengguna demo (seeder tidak dirangkai ke `DatabaseSeeder`). Verifikasi: kueri `users where email like '%@demo.aygkos.test'` mengembalikan 0 baris.
- [x] 7.2 Jalankan `composer test` (pint + phpstan level 7 atas `database/` + pest). Verifikasi: seluruh gate hijau tanpa perubahan kode seeder sesudahnya.
- [ ] 7.3 Cek halaman daftar kost publik dan antrean verifikasi Admin memakai data demo: filter status, filter Pemilik Kost aktif, dan hitungan kamar tersedia berperilaku sesuai spek. Verifikasi: jumlah kartu di daftar publik sama dengan jumlah kost `disetujui` milik Pemilik Kost aktif.
- [x] 7.4 Catat perkakas ini di `docs/ROADMAP.md` (bagian M3.2) dengan perintah pemanggilannya. Verifikasi: `grep -n "DemoDataSeeder" docs/ROADMAP.md` mengembalikan baris catatan.
