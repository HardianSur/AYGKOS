# Proposal

## Why

Dashboard Pemilik Kost dan Dashboard Admin akan dikerjakan dua orang berbeda secara paralel, tetapi keduanya membutuhkan hal yang sama: rute per peran, pengalihan `/dashboard`, menu sidebar, pustaka chart, dan komponen dasar chart. Bila kebutuhan bersama itu ditulis di salah satu change fitur, change lain harus menunggu dan kedua cabang akan berebut berkas yang sama.

## What Changes

- Menambah rute `owner.dashboard` dan memastikan `admin.dashboard` tetap tersedia; keduanya dijaga middleware peran dan `verified`.
- Menambah `Owner\DashboardController` dan halaman `owner/dashboard.tsx` sebagai kerangka kosong yang siap diisi data, serta mempertahankan `Admin\DashboardController` dan `dashboard.tsx` sebagai kerangka Admin.
- Mengubah `/dashboard` menjadi pengalih peran: Customer ke `/`, Pemilik Kost ke `/owner/dashboard`, Admin ke `/admin/dashboard`.
- Memperbarui sidebar agar menu Dashboard menunjuk halaman sesuai peran.
- Menambah dependensi `recharts` dan komponen `ChartCard` bersama di `resources/js/components/charts/chart-card.tsx` berisi bingkai, judul, ringkasan teks tersembunyi, keadaan kosong, dan tinggi responsif.
- Memperbarui spec `dashboard/role-home` menjadi bentuk final; change fitur tidak lagi menyentuh spec itu.
- **BREAKING**: Pemilik Kost dan Admin tidak lagi melihat `/dashboard` generik; masing-masing dialihkan ke area perannya.

Di luar scope: isi data, query agregat, chart per fitur, dan perluasan `FR-DSH-02`. Ketiganya masuk change fitur masing-masing.

## Capabilities

### New Capabilities

- Tidak ada. Komponen chart bersama bersifat pendukung implementasi dan tidak menambah capability baru.

### Modified Capabilities

- `dashboard/role-home`: pengalihan `/dashboard`, halaman dashboard per peran, dan navigasi sidebar menjadi bentuk final. Setelah change ini, spec stabil dan tidak disentuh change fitur.

## Impact

- `routes/web.php`: route `owner.dashboard` baru dan pengalihan `/dashboard`.
- `app/Http/Controllers/Owner/DashboardController.php`: controller kerangka baru.
- `app/Http/Controllers/Admin/DashboardController.php`: tetap merender `dashboard` sebagai kerangka Admin.
- `resources/js/pages/owner/dashboard.tsx` dan `resources/js/pages/dashboard.tsx`: kerangka halaman.
- `resources/js/components/app-sidebar.tsx`: menu Dashboard per peran.
- `resources/js/components/charts/chart-card.tsx`: komponen bingkai chart bersama.
- `package.json` dan `package-lock.json`: `recharts`.
- `tests/Feature/DashboardTest.php` dan test akses dashboard per peran.
- Tidak ada perubahan `docs/ERD/erd.md` maupun `docs/FunctionalRequirment/functional_requirment.md`, sehingga tidak ada versi dokumen baru.

## Dependency

Change `add-owner-dashboard` dan `add-admin-dashboard` bergantung pada change ini. Keduanya tidak saling bergantung dan boleh dikerjakan bersamaan setelah fondasi masuk.
