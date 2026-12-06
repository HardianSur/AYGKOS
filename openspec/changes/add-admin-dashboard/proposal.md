# Proposal

## Why

`FR-DSH-02` mewajibkan Admin melihat jumlah kost menunggu verifikasi dan jumlah aduan baru, tetapi `/admin/dashboard` masih merender halaman placeholder tanpa angka dan tanpa cara cepat menuju antrean verifikasi.

## What Changes

- Mengisi halaman `/admin/dashboard` yang sudah disediakan fondasi dengan dua KPI: kost menunggu verifikasi dan aduan baru.
- Menambah tiga chart interaktif: kost per status verifikasi, aduan per status, dan aduan per kategori.
- Menambah query agregat di `Admin\DashboardController`: hitungan kost per status dan hitungan aduan per status serta per kategori, dalam dua query.
- Klik batang status kost membuka `/admin/kosts?status=...` yang sudah menerima filter.
- **BREAKING**: memperluas `FR-DSH-02` dari dua angka menjadi dua angka ditambah empat kelompok ringkasan dalam bentuk chart.
- Menaikkan `docs/FunctionalRequirment/functional_requirment.md` ke **V005**: versi lama diarsipkan ke `logs/V004-functional_requirment.md` dan `release.md` mendapat baris V005.

Di luar scope change ini: halaman penanganan aduan (FR-ADU-04, M4.1), laporan periodik (FR-ADM-REP-01), pengguna per peran, dashboard Pemilik Kost, rute, sidebar, `recharts`, dan `ChartCard` (fondasi).

## Capabilities

### New Capabilities

- `admin/dashboard`: perhitungan dan penyajian KPI serta chart dashboard Admin, termasuk perluasan `FR-DSH-02`.

### Modified Capabilities

- Tidak ada. `dashboard/role-home` sudah dalam bentuk final setelah change fondasi dan tidak disentuh lagi.

## Impact

- `app/Http/Controllers/Admin/DashboardController.php`: query agregat dan props halaman.
- `resources/js/pages/dashboard.tsx`: halaman Admin dengan KPI, tiga chart, dan keadaan kosong.
- `resources/js/components/charts/status-bar-chart.tsx`, `complaint-status-chart.tsx`, `complaint-category-chart.tsx`: chart khusus Admin, memakai `ChartCard` dari fondasi.
- `tests/Feature/Admin/DashboardTest.php`: test akses dan angka.
- `docs/FunctionalRequirment/functional_requirment.md`: **target V005**.
- `docs/FunctionalRequirment/logs/V004-functional_requirment.md`: arsip versi lama.
- `docs/FunctionalRequirment/release.md`: baris V005.
- Tidak ada perubahan `routes/web.php`, `app-sidebar.tsx`, `package.json`, `package-lock.json`, maupun `dashboard/role-home`.
- Tidak ada perubahan `docs/ERD/erd.md`.

## Dependency

Bergantung pada change `add-dashboard-foundation`. Tidak bergantung pada `add-owner-dashboard`; nama komponen chart sengaja dipisah agar kedua change tidak menyentuh berkas yang sama.
