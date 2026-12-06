# Proposal

## Why

`FR-DSH-01` mewajibkan Pemilik Kost melihat jumlah kost per status verifikasi, jumlah kamar tersedia, dan jumlah kamar terisi per tipe kamar, tetapi belum ada halaman yang menampilkan angka itu. Pemilik Kost juga belum punya angka untuk memantau kost yang menunggu verifikasi atau kamar yang masih kosong.

## What Changes

- Mengisi halaman `/owner/dashboard` yang sudah disediakan fondasi dengan tiga chart interaktif: kost per status verifikasi, komposisi kamar tersedia dan terisi, serta keterisian per tipe kamar.
- Menambah tabel keterisian per tipe kamar di bawah chart ketiga, dengan kolom total, tersedia, terisi, dan persentase.
- Menambah query agregat di `Owner\DashboardController`: hitungan kost mencakup kelima status, angka kamar hanya dari kost `disetujui` dengan tipe kamar `aktif`.
- Menambah filter `status` pada daftar kost milik Pemilik Kost agar klik segmen status membuka daftar yang benar.
- Menambah test dashboard owner dan test filter status.

Di luar scope change ini: rute, pengalihan `/dashboard`, sidebar, pemasangan `recharts`, dan komponen `ChartCard` (sudah disediakan `add-dashboard-foundation`); dashboard Admin; data pendapatan, booking, favorit, dan notifikasi.

## Capabilities

### New Capabilities

- `owner/dashboard`: perhitungan dan penyajian angka dashboard Pemilik Kost berupa chart kost per status, kamar tersedia, keterisian per tipe kamar, serta tabel dan keadaan kosongnya.

### Modified Capabilities

- `owner/kost-submission`: daftar kost milik Pemilik Kost menerima penyaringan status dari dashboard.

## Impact

- `app/Http/Controllers/Owner/DashboardController.php`: query agregat dan props halaman.
- `app/Http/Controllers/Owner/KostController.php`: dukungan filter `status`.
- `resources/js/pages/owner/dashboard.tsx`: tiga panel chart, tabel keterisian, keadaan kosong.
- `resources/js/components/charts/status-bar-chart.tsx`, `room-availability-chart.tsx`, `occupancy-chart.tsx`: chart khusus owner, memakai `ChartCard` dari fondasi.
- `tests/Feature/Owner/DashboardTest.php` dan test filter daftar kost.
- Tidak ada perubahan `routes/web.php`, `app-sidebar.tsx`, `package.json`, `package-lock.json`, maupun `dashboard/role-home`.
- Tidak ada perubahan `docs/ERD/erd.md` maupun `docs/FunctionalRequirment/functional_requirment.md`, sehingga tidak ada versi dokumen baru.

## Dependency

Bergantung pada change `add-dashboard-foundation` yang sudah menyediakan rute, pengalihan, sidebar, `recharts`, dan `ChartCard`. Tidak bergantung pada `add-admin-dashboard`.
