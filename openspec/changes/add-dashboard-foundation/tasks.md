# Tasks

## 1. Dependensi dan komponen bersama

- [ ] 1.1 Pasang `recharts` dengan `npm install recharts`; verifikasi `package.json` dan `package-lock.json` berubah hanya karena dependensi itu.
- [ ] 1.2 Buat `resources/js/components/charts/chart-card.tsx` sesuai kontrak pada `design.md` (judul, ringkasan tersembunyi, keadaan kosong, aksi opsional, tinggi responsif); verifikasi `npm run check` dan `npm run types:check` lolos.

## 2. Rute dan halaman kerangka

- [ ] 2.1 Tambah `Owner\DashboardController` dan rute `GET /owner/dashboard` bernama `owner.dashboard` di grup `auth`, `verified`, `role:pemilik_kost` dengan otorisasi `viewAny` pada `Kost`; verifikasi `php artisan route:list --name=owner.dashboard`.
- [ ] 2.2 Buat `resources/js/pages/owner/dashboard.tsx` sebagai kerangka kosong; pastikan `Admin\DashboardController` tetap merender `dashboard`.
- [ ] 2.3 Ubah closure `/dashboard` menjadi pengalih peran: Customer ke `home`, Pemilik Kost ke `owner.dashboard`, Admin ke `admin.dashboard`, peran lain 403; verifikasi dengan test.
- [ ] 2.4 Ubah menu Dashboard di `resources/js/components/app-sidebar.tsx` agar menunjuk halaman sesuai peran; verifikasi `npm run types:check` setelah wayfinder digenerate.

## 3. Test dan penutup

- [ ] 3.1 Perbarui `tests/Feature/DashboardTest.php`: Customer dialihkan ke `/`, owner ke `/owner/dashboard`, admin ke `/admin/dashboard`; verifikasi `php artisan test --filter=Dashboard`.
- [ ] 3.2 Tambah test akses: owner membuka `/owner/dashboard` mendapat 200, Customer/Admin mendapat 403; Admin membuka `/admin/dashboard` mendapat 200, owner/customer 403.
- [ ] 3.3 Jalankan `composer test`, `npm run check`, `npm run types:check`, dan `npm run build`; semua harus lolos sebelum change diarsipkan.

## Workflow follow-up

- Arsipkan change setelah review dan semua gate hijau. Setelah arsip, `add-owner-dashboard` dan `add-admin-dashboard` boleh dikerjakan bersamaan.
