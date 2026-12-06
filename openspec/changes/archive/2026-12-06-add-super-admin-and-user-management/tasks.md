# Tasks

## 1. Peran Super Admin

- [x] 1.1 Tambah `super_admin` ke `RoleSeeder` dan pastikan seeder aman dijalankan berulang; verifikasi lewat tes seeder yang memeriksa empat nama peran dan jumlah baris tetap empat pada pemanggilan kedua.
- [x] 1.2 Tambah `User::isAdmin()` dan `User::isSuperAdmin()`; verifikasi dengan tes unit yang mencakup keempat peran dan akun tanpa peran.
- [x] 1.3 Tambah `super_admin` ke `match` route `/dashboard` dan ubah grup admin menjadi `role:admin,super_admin` di `routes/web.php`; verifikasi dengan tes bahwa Super Admin membuka `/admin/dashboard` dan `/dashboard` tanpa 403.
- [x] 1.4 Ganti setiap perbandingan `role === 'admin'` dan `role?->name === 'admin'` dengan `isAdmin()` pada `KostPolicy`, `app-sidebar.tsx`, dan `landing-navbar.tsx`; verifikasi dengan `rg "=== 'admin'|'admin' ==="` tidak menyisakan perbandingan peran, lalu jalankan tes akses admin sebagai Super Admin.

## 2. Backend Halaman Pengguna

- [x] 2.1 Buat `Admin/UserController@index` dengan pagination 10 baris, urutan terbaru, filter `role` dan `status`, pencarian `q` pada nama atau email, serta kirim `filters` ke Inertia; verifikasi dengan tes yang memeriksa hasil filter, pencarian, penggabungan ketiganya, dan halaman kedua tetap membawa query.
- [x] 2.2 Buat `UpdateUserStatusRequest`; verifikasi dengan tes validasi untuk `is_active` wajib boolean dan masukan lain ditolak.
- [x] 2.3 Buat `UserPolicy@updateStatus` dan endpoint `PUT /admin/users/{user}/status`; verifikasi dengan tes matriks: Admin boleh mengubah Customer dan Pemilik Kost, Admin ditolak pada Admin dan Super Admin, Super Admin boleh mengubah Admin, dan perubahan status tersimpan.
- [x] 2.4 Tegakkan larangan mengubah status akun sendiri dan akun Super Admin mana pun; verifikasi dengan tes yang memastikan data sasaran tidak berubah dan galat terlihat pengguna.
- [x] 2.5 Verifikasi efek nonaktif memakai perilaku yang sudah ada: login berikutnya ditolak, dan kost milik Pemilik Kost nonaktif hilang dari katalog serta pencarian; tambahkan tes integrasi untuk keduanya bila belum ada.

## 3. Frontend Halaman Pengguna

- [x] 3.1 Buat halaman `pages/admin/users/index.tsx` beserta tabel, filter bar, pagination, dan dialog konfirmasi dengan pola yang sama seperti Verifikasi Kost; verifikasi dengan membuka halaman dan memastikan filter, pencarian, pagination, serta tombol aktif/nonaktif bekerja.
- [x] 3.2 Tampilkan label peran dan badge status, dan nonaktifkan tombol aksi pada baris akun sendiri serta baris yang tidak boleh disentuh peran yang sedang masuk, disertai alasan; verifikasi dengan login sebagai Admin dan Super Admin pada data demo.
- [x] 3.3 Pastikan tabel responsif di layar sempit, tombol dapat dijangkau keyboard dengan fokus terlihat, dan dialog dapat ditutup dengan Escape; verifikasi manual pada lebar 375px dan navigasi Tab.
- [x] 3.4 Tambah item navigasi pengguna pada sidebar admin dan verifikasi halaman dapat dibuka dari sidebar; jalankan `npm run check`, `npm run types:check`, dan `npm run build`.

## 4. Seeder Demo

- [x] 4.1 Sesuaikan konstanta volume dan distribusi di `DemoData/KostTemplate.php`: 300 owner, 250 kost, 400 tipe kamar, kota dan status yang dijumlahkan tepat, 10 owner nonaktif, 20 customer nonaktif, 1 admin nonaktif, 3 kost soft-deleted, 30 tipe kamar nonaktif; verifikasi dengan menjumlahkan setiap distribusi dan mencocokkannya ke konstanta volume.
- [x] 4.2 Tulis ulang pembuatan pengguna di `DemoDataSeeder` secara batch dengan satu hash password: 1 super admin, 10 admin, 1000 customer, 300 Pemilik Kost, semuanya berdomain `@demo.aygkos.test` dan sudah terverifikasi sesuai peran; ubah `purge()` agar menghapus seluruh pengguna demo; verifikasi dengan menjalankan seeder dua kali dan memeriksa jumlah akun per peran tetap sama.
- [x] 4.3 Sesuaikan pembuatan kost agar 250 kost dimiliki owner indeks 0..249 dan sebarkan `reviewed_by` ke beberapa admin; verifikasi dengan query yang memastikan tidak ada owner dengan lebih dari satu kost dan kolom peninjau tidak hanya satu akun.
- [x] 4.4 Buat tipe kamar yang mencakup `available_rooms` nol, `status` nonaktif, dan `deleted_at` terisi; verifikasi bahwa keempat status ketersediaan dapat dihasilkan dari data yang tersedia.
- [x] 4.5 Isi favorit untuk lima customer pertama dengan tujuh kondisi: tersedia, penuh, kamar nonaktif, kost ditangguhkan, owner nonaktif, kamar soft-deleted, dan kost soft-deleted, dengan tipe kost bervariasi dan satu baris tanpa nomor WhatsApp pemilik; verifikasi dengan membuka halaman favorit setiap akun dan mencocokkan status tiap baris.
- [x] 4.6 Jalankan `php artisan db:seed --class=DemoDataSeeder` lalu periksa jumlah baris tiap tabel dan akun demo dapat login dengan password `password`.

## 5. Dokumen

- [x] 5.1 Perbarui `docs/FunctionalRequirment/functional_requirment.md` ke V006: tambah `FR-ADM-USR-02` untuk kewenangan Super Admin dan sesuaikan daftar aktor pada baris yang menyebut Admin untuk login dan pengelolaan pengguna; verifikasi setiap kode FR baru punya aktor, fitur, requirement, dan prioritas.
- [x] 5.2 Pensiunkan V005 ke `docs/FunctionalRequirment/logs/V005-functional_requirment.md` dan tambah baris V006 di `docs/FunctionalRequirment/release.md` dengan format tanggal `dd-mm-yyyy:HH:MM WIB`, jenis `major`, dan rujukan change ini; verifikasi `release.md` hanya punya satu baris dengan status `Dipensiunkan: -`.
- [x] 5.3 Perbarui `docs/ROADMAP.md` M4.3 dan `docs/ARCHITECTURE.md` bagian peran dan pengelolaan pengguna; verifikasi tidak ada lagi pernyataan bahwa aplikasi hanya punya tiga peran.

## 6. Pemeriksaan Akhir

- [x] 6.1 Jalankan `composer test`, `npm run check`, `npm run types:check`, dan `npm run build`; perbaiki setiap kegagalan sebelum menyatakan selesai.
- [x] 6.2 Tinjau diff untuk import rusak, kode mati, dan perubahan di luar scope; verifikasi dengan `rg` pada sisa perbandingan peran dan daftar tiga peran.

## Workflow follow-up

- Arsipkan change setelah review proyek terpenuhi.
- Verifikasi hasil arsip menambahkan `admin/user-management` dan memperbarui `domain/identity-accounts`.
