# Tasks

## 1. Backend pembuatan akun Admin

- [x] 1.1 Tambahkan `createAdmin` pada `UserPolicy` (hanya Super Admin aktif) dan `StoreAdminRequest` (nama, email format+unik, kata sandi memakai `PasswordValidationRules` + konfirmasi) — terverifikasi lewat tes pada 1.3
- [x] 1.2 Tambahkan route `POST /admin/users` dan `UserController@store` (peran hasil selalu `admin`, `email_verified_at` terisi, toast sukses pola `updateStatus`), serta prop `can_create_admin` pada `index` — terverifikasi `php artisan route:list --name=admin.users` memuat `admin.users.store`
- [x] 1.3 Tambahkan skenario tes pembuatan admin di `tests/Feature/Admin/UserManagementTest.php` (berhasil + langsung bisa login, tombol/prop untuk Admin biasa false, Admin biasa 403 tanpa akun tercipta, tamu/Customer ditolak, email duplikat dan konfirmasi/kekuatan kata sandi galat per kolom, nilai peran klien selain `admin` tidak mengubah peran hasil) — terverifikasi `./vendor/bin/pest tests/Feature/Admin/UserManagementTest.php` hijau
- [x] 1.4 Jalankan `php artisan wayfinder:generate` — terverifikasi helper `store` tersedia di hasil generate `@/routes/admin/users` tanpa edit manual

## 2. Frontend dialog Tambah Admin

- [x] 2.1 Buat komponen dialog pembuatan admin mengikuti pola `ToggleStatusDialog` (`useForm`, galat per kolom, form reset dan dialog tertutup saat sukses) dan tombol "Tambah Admin" di header `admin/users/index.tsx` yang hanya dirender bila `can_create_admin` — terverifikasi `npm run types:check` hijau
- [x] 2.2 Uji manual di browser: login Super Admin melihat tombol, membuat akun Admin muncul toast dan baris baru ber-peran Admin yang bisa login; login Admin biasa tidak melihat tombol — terverifikasi lewat pengamatan langsung pada `/admin/users`

## 3. Landing: hero, kota, footer, logo

- [x] 3.1 Hapus `HeroSummary` dari `landing-hero.tsx` (foto ketiga di bawah foto utama, tinggi disesuaikan), hapus prop `cityCount` dari `landing.tsx` dan hitungannya di `LandingController`, sesuaikan/ganti tes `cityCount` di `tests/Feature/LandingTest.php` — terverifikasi `./vendor/bin/pest tests/Feature/LandingTest.php` hijau dan tidak ada teks "Kost tampil" pada hero
- [x] 3.2 Ubah kartu kota di `landing-cities.tsx` menjadi tautan Inertia ke `kosts.index` dengan query `kota` (nama aksesibel menyebut pencarian kota), hapus prop `hasRecommendations` dari kartu dan `landing.tsx` — terverifikasi `npm run types:check` hijau dan kartu tetap tautan saat daftar rekomendasi kosong
- [x] 3.3 Tambahkan baris copyright 2026 AYGKOS pada footer `landing.tsx` — terverifikasi teks copyright tampil pada footer di browser
- [x] 3.4 Ganti path SVG Laravel pada `app-logo-icon.tsx` dengan rumah filled dalam viewBox yang sama, tanpa mengubah pemakai — terverifikasi `npm run build` hijau dan logo rumah terlihat di navbar landing serta sidebar
- [x] 3.5 Verifikasi visual hero pada desktop dan mobile (grid seimbang tanpa card statistik, foto tidak bertumpuk aneh) — terverifikasi dari screenshot kedua ukuran layar

## 4. Dokumentasi FR V012

- [x] 4.1 Pensiunkan isi V011 saat ini ke `docs/FunctionalRequirment/logs/V011-functional_requirment.md` dengan stempel `Dipensiunkan` terisi (format `dd-mm-yyyy:HH:MM WIB`), lalu jadikan berkas utama V012 dengan FR-AUT-01 diamendemen dan baris FR-ADM-USR-03 baru — terverifikasi berkas log V011 ada, header berkas utama V012, kedua kode FR tampil dengan bunyi baru
- [x] 4.2 Tambahkan baris V012 pada `docs/FunctionalRequirment/release.md` — terverifikasi `grep V012 docs/FunctionalRequirment/release.md` menemukan barisnya

## 5. Gate akhir

- [x] 5.1 Jalankan gate repo `composer test`, `npm run check`, `npm run types:check`, `npm run build` — terverifikasi semuanya hijau tanpa kegagalan yang diklaim selesai
- [x] 5.2 Jalankan audit antislop mode AFTER atas UI yang berubah dan serahkan daftar temuan bernomor kepada user; perbaiki hanya nomor yang dipilih user — terverifikasi daftar temuan tersampaikan sebelum perubahan dinyatakan selesai
- [x] 5.3 Jalankan `openspec validate add-admin-account-and-landing-fixes` — terverifikasi valid tanpa galat

## Workflow follow-up

- Archive change ini setelah review proyek terpenuhi, termasuk penggabungan delta spec ke `openspec/specs/`.
- Verifikasi hasil archive dan perbarui status implementasi di `docs/ROADMAP.md` bila fase terkait berubah.
