# Tasks

## 1. Pencarian antrean aduan Admin

- [x] 1.1 Tambah parameter `q` pada `Admin\ComplaintController@index`: normalisasi `trim`, escape wildcard, cari judul/deskripsi/nama+email pengadu/nama kost dengan `whereLike` case-insensitive dalam satu `where` grup, tetap gabung `status` dan `category`; verifikasi lewat test di `tests/Feature/Admin/ComplaintTest.php` untuk pencarian judul, pengadu, kost, gabungan dengan filter, `q` kosong, dan `%` literal.
- [x] 1.2 Tambah isian pencarian pada `resources/js/pages/admin/complaints/index.tsx` memakai nilai awal `filters.q`, kirim lewat query URL bersama `status`/`category`; verifikasi `npm run types:check`, `npm run check`, dan `npm run build` sukses.

## 2. Ubah cepat kamar tersedia

- [x] 2.1 Tambah route `PATCH /owner/kosts/{kost}/room-types/{roomType}/available-rooms` (nama `owner.room-types.available-rooms.update`), FormRequest validasi `available_rooms` integer `min:0` `lte:total_rooms`, dan Action `UpdateAvailableRooms` dengan otorisasi + `GuardsRoomTypeFreeze` yang hanya mengisi `available_rooms`; verifikasi test di `tests/Feature/Owner/RoomTypeManagementTest.php` untuk simpan valid, nilai > total, negatif/non-integer, bukan pemilik (403), dan kost dibekukan.
- [x] 2.2 Tambah tombol aksi cepat dan dialog ubah `available_rooms` pada kartu tipe kamar non-beku (termasuk `available_rooms = 0`) di `resources/js/pages/owner/kosts/types/index.tsx`; verifikasi `npm run types:check`, `npm run check`, dan `npm run build` sukses.

## 3. Dialog login Guest pada detail kost

- [x] 3.1 Ekstrak `LoginRequiredDialog` di `resources/js/components/kost/` dan ubah `FavoriteButton` agar Guest selalu melihat dialog dengan tautan masuk ber-`redirect` bila `loginRedirect` diberikan; verifikasi lewat test `tests/Feature/Customer/FavoriteDetailTest.php` atau `tests/Feature/Search/RoomTypeDetailTest.php` untuk prop `loginRedirect` masih dikirim, dan `npm run types:check`.
- [x] 3.2 Ubah tombol **Laporkan** di `resources/js/pages/kosts/show.tsx` agar Guest membuka `LoginRequiredDialog` dengan `redirect` ke detail tipe kamar, bukan `reportHref` langsung ke login; verifikasi prop `reportUrl`/`canReport` tetap sesuai lewat test `tests/Feature/Search/RoomTypeDetailTest.php` dan `tests/Feature/Complaint/*`.

## 4. Sidebar dan navigasi

- [x] 4.1 Ubah `resources/js/components/app-sidebar.tsx` dan `nav-main.tsx` agar Dashboard tanpa label, Admin/Super Admin punya grup Operasional (Verifikasi Kost, Aduan) dan Manajemen (Pengguna, Fasilitas, Peraturan), Owner tetap Dashboard/Kost Saya/Aduan Saya; verifikasi `npm run types:check` dan `npm run check`.
- [x] 4.2 Hapus menu Repository/Documentation dari `footerNavItems` di `app-sidebar.tsx` dan `rightNavItems` di `app-header.tsx`; verifikasi dengan grep tidak ada sisa label Repository/Documentation di komponen navigasi dan `npm run build` sukses.

## 5. Identitas visual AYGKOS

- [x] 5.1 Ganti `public/favicon.svg` dengan logo rumah viewBox `0 0 40 42`, generate `public/favicon.ico` 32x32 dan `public/apple-touch-icon.png` 180x180 dari SVG yang sama; verifikasi ketiga berkas ada, bukan ikon Laravel, dan dapat dimuat di `/favicon.svg`, `/favicon.ico`, `/apple-touch-icon.png`.
- [x] 5.2 Ubah default `name` di `config/app.php` dan `.env.example` ke `AYGKOS`; verifikasi halaman HTML tidak memuat judul cadangan "Laravel".
- [x] 5.3 Publikasikan `resources/views/vendor/mail/html/header.blade.php` dan tambah aset PNG logo `public/images/aygkos-logo.png` agar header email menampilkan logo rumah AYGKOS dengan `alt="AYGKOS"`; verifikasi lewat test baru yang merender header/markdown mail dan memastikan memuat `AYGKOS` tanpa logo Laravel.

## 6. Integrasi

- [x] 6.1 Jalankan `composer test`, `npm run check`, `npm run types:check`, dan `npm run build`; verifikasi semua hijau dan tidak ada menu Repository/Documentation tersisa.

## Workflow follow-up

- Jalankan apply perubahan melalui alur `openspec-apply-change`.
- Arsipkan change setelah semua tugas selesai dan gate hijau.
