# Proposal

## Why

`FR-DSH-02` mewajibkan Admin melihat jumlah kost menunggu verifikasi dan jumlah aduan baru, tetapi `/admin/dashboard` masih merender halaman placeholder tanpa angka dan tanpa cara cepat menuju antrean verifikasi.

## What Changes

- Mengisi halaman `/admin/dashboard` yang sudah disediakan fondasi dengan tiga KPI: kost menunggu verifikasi, aduan baru, dan kamar tersedia (penjumlahan `available_rooms` tipe kamar aktif pada kost yang belum dihapus, tanpa memandang status verifikasi).
- Menambah empat chart interaktif: kost per status verifikasi, aduan per status, aduan per kategori, dan pengguna per peran yang dibaca dari tabel `roles` sehingga peran baru ikut tampil tanpa perubahan halaman.
- Menambah query agregat di `Admin\DashboardController`: kost per status, aduan per status, aduan per kategori, kamar tersedia, serta pengguna per peran, masing-masing dengan periode chart-nya sendiri.
- Klik batang status kost membuka `/admin/kosts?status=...` yang sudah menerima filter.
- Menambah penyaring periode pada setiap chart: kost, aduan per status, aduan per kategori, dan pengguna per peran masing-masing memakai rentang `created_at` sendiri lewat satu tombol di kanan atas kartu yang membuka pilihan rentang cepat dan kalender; kamar tersedia tetap snapshot saat ini dan diberi label.
- Menghapus item sidebar "Admin" karena dashboard Admin dapat dibuka dari menu Dashboard.
- Menutup `FR-ADM-REP-01` dan `FR-ADM-REP-02` lewat halaman dashboard, tanpa halaman laporan terpisah.
- **BREAKING**: memperluas `FR-DSH-02` dari dua angka menjadi dua angka ditambah lima kelompok ringkasan dalam bentuk KPI dan chart.
- Menaikkan `docs/FunctionalRequirment/functional_requirment.md` ke **V009**: versi lama diarsipkan ke `logs/V008-functional_requirment.md` dan `release.md` mendapat baris V009.

Di luar scope change ini: halaman penanganan aduan (FR-ADU-04, M4.1), halaman laporan terpisah (ringkasan disajikan di dashboard), riwayat perubahan status sebagai dasar filter, dashboard Pemilik Kost, `/admin/reports`, rute, `recharts`, dan struktur `ChartCard` (fondasi).

## Capabilities

### New Capabilities

- `admin/dashboard`: perhitungan dan penyajian KPI serta chart dashboard Admin, termasuk perluasan `FR-DSH-02`.

### Modified Capabilities

- Tidak ada. `dashboard/role-home` sudah dalam bentuk final setelah change fondasi dan tidak disentuh lagi.

## Impact

- `app/Http/Controllers/Admin/DashboardController.php`: query agregat per chart (kost per status, aduan per status, aduan per kategori, kamar tersedia, pengguna per peran), parsing periode per prefix, dan props halaman.
- `resources/js/pages/dashboard.tsx`: halaman Admin dengan tiga KPI, empat chart, penyaring periode per chart melalui prop `action`, dan keadaan kosong.
- `resources/js/components/admin/dashboard/chart-period-filter.tsx`: tombol rentang di kepala kartu dengan panel rentang cepat dan kalender (popover di desktop, dialog di ponsel).
- `resources/js/components/ui/popover.tsx`, `resources/js/components/ui/calendar.tsx`: komponen shadcn untuk panel dan kalender.
- `resources/js/components/charts/chart-focus.tsx`: fokus batang dan tooltip papan ketik dipindahkan ke `ChartFocusCanvas` agar fokus tidak hilang saat tooltip dirender.
- `resources/js/components/charts/status-bar-chart.tsx`, `complaint-status-chart.tsx`, `complaint-category-chart.tsx`, `role-bar-chart.tsx`: chart khusus Admin, memakai `ChartCard` dari fondasi.
- `resources/js/components/app-sidebar.tsx`: hapus item "Admin".
- `tests/Feature/Admin/DashboardTest.php`: test akses, angka, dan periode per chart.
- `docs/FunctionalRequirment/functional_requirment.md`: **target V009**.
- `docs/FunctionalRequirment/logs/V008-functional_requirment.md`: arsip versi lama.
- `docs/FunctionalRequirment/release.md`: baris V009.
- Tidak ada perubahan `routes/web.php`, `package.json`, `package-lock.json`, maupun `dashboard/role-home`.
- Tidak ada perubahan `docs/ERD/erd.md`.

## Dependency

Bergantung pada change `add-dashboard-foundation`. Tidak bergantung pada `add-owner-dashboard`; nama komponen chart sengaja dipisah agar kedua change tidak menyentuh berkas yang sama.
