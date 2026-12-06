# Tasks

## 1. Backend halaman akun Customer

- [ ] 1.1 Buat `app/Actions/Profile/UpdateProfile.php` yang memuat alur simpan profil dari `Settings\ProfileController@update` (isi atribut, reset `email_verified_at` saat email berubah, simpan avatar baru, hapus avatar lama, kembalikan `false` saat penyimpanan avatar gagal) dan panggil action itu dari controller Settings; verifikasi `php artisan test --filter=ProfileUpdateTest` tetap hijau.
- [ ] 1.2 Buat `app/Http/Controllers/Customer/ProfileController.php` dengan `edit`, `update`, `updatePassword`, dan `destroy` yang memakai `ProfileUpdateRequest`, `PasswordUpdateRequest`, `ProfileDeleteRequest`, `StoreImage`, dan action `UpdateProfile`; verifikasi `./vendor/bin/phpstan analyse` tidak melaporkan galat pada controller baru.
- [ ] 1.3 Tambahkan group route `customer.profile.*` di `routes/web.php` (`GET/PATCH /profile`, `PUT /profile/password`, `DELETE /profile`) dengan middleware `auth`, `verified`, `role:customer`; verifikasi `php artisan route:list --name=customer.profile` menampilkan empat route dengan middleware yang benar.
- [ ] 1.4 Tambahkan middleware `RedirectCustomerFromSettings` dan pasang pada kedua group di `routes/settings.php`; verifikasi `php artisan route:list --path=settings --columns=method,uri,name,middleware` menunjukkan middleware terpasang pada route Settings.
- [ ] 1.5 Buat `tests/Feature/Customer/ProfileTest.php`: halaman `/profile` merender komponen `customer/profile` dengan props `mustVerifyEmail`, `status`, dan `passwordRules`; Customer dapat memperbarui nama, email, dan avatar; password berubah dengan password lama yang benar dan ditolak saat salah; hapus akun mengakhiri sesi; verifikasi `php artisan test --filter=CustomerProfileTest`.
- [ ] 1.6 Tambahkan test penjagaan akses di file yang sama: tamu dialihkan ke login, Customer belum terverifikasi dialihkan ke verifikasi, Pemilik Kost/Admin menerima 403, dan Customer yang membuka `/settings/profile`, `/settings/security`, serta `/settings/appearance` dialihkan ke `/profile`; verifikasi test tersebut hijau.
- [ ] 1.7 Sesuaikan `tests/Feature/Settings/ProfileUpdateTest.php` dan `tests/Feature/Settings/SecurityTest.php` agar memakai akun Pemilik Kost/Admin untuk route Settings, lalu verifikasi `php artisan test --filter=Settings` hijau.

## 2. Frontend halaman akun Customer

- [ ] 2.1 Jalankan `php artisan wayfinder:generate` agar helper route `customer.profile.*` tersedia; verifikasi `resources/js/routes` dan `resources/js/actions` memuat helper Customer Profile tanpa galat TypeScript.
- [ ] 2.2 Buat `resources/js/pages/customer/profile.tsx` dengan shell publik (`LandingNavbar`, skip-link, `main max-w-[1200px]`, footer), tiga kartu (Profil, Keamanan, Hapus akun), label bahasa Indonesia, pratinjau avatar, fokus galat, dan dialog konfirmasi hapus akun; verifikasi `npm run types:check` dan `npm run check` lolos.
- [ ] 2.3 Daftarkan `customer/profile` sebagai layout `null` di `resources/js/app.tsx`; verifikasi halaman dirender tanpa sidebar aplikasi dan `npm run types:check` tetap lolos.
- [ ] 2.4 Tambahkan item "Profil" (ikon `UserRound`) pada dropdown `LandingNavbar` hanya saat `user.role === 'customer'`, menuju route `customer.profile.edit`; verifikasi `npm run check` dan `npm run types:check` lolos serta tautan tampil di landing, pencarian, detail kost, dan favorit.
- [ ] 2.5 Periksa tampilan di lebar 360 px dan desktop, mode terang dan gelap: kartu tidak meluber, tombol dan input dapat dijangkau keyboard, label serta pesan galat terbaca; verifikasi dengan pemeriksaan manual di browser.

## 3. Integrasi dan gate

- [ ] 3.1 Jalankan `composer test` (pint, phpstan level 7, pest) dan perbaiki setiap temuan sampai hijau.
- [ ] 3.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`; perbaiki setiap temuan sampai ketiganya lolos.
- [ ] 3.3 Uji manual alur Customer: unggah foto potret, ubah nama dan email, ubah password dengan password lama salah lalu benar, buka `/settings/profile` dan pastikan dialihkan ke `/profile`, lalu hapus akun dan pastikan sesi berakhir.

## Workflow follow-up

- Arsipkan change setelah tinjauan terpenuhi dan gate hijau.
- Verifikasi hasil arsip: delta `profile/account-profile` masuk ke `openspec/specs/` dan change berpindah ke `openspec/changes/archive/`.
