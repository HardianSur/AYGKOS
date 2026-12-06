# Tasks

## 1. Agregasi angka dashboard

- [ ] 1.1 Isi `Admin\DashboardController` dengan query hitungan kost per status seluruh pengguna, kelima status selalu terisi nol, kost terhapus lunak tidak dihitung; verifikasi test membandingkan `kostStatusCounts`.
- [ ] 1.2 Implementasi query hitungan aduan per status dan per kategori, dengan nilai nol untuk status/kategori tanpa aduan; verifikasi test membandingkan `complaintStatusCounts` dan `complaintCategoryCounts`.
- [ ] 1.3 Turunkan KPI `pendingKosts` dan `newComplaints` dari hasil query tanpa query tambahan; verifikasi test memastikan angkanya sesuai fixture.
- [ ] 1.4 Tambah test akses: Admin aktif mendapat 200 dan komponen `dashboard`, Customer dan Pemilik Kost mendapat 403; verifikasi `php artisan test --filter=Dashboard`.

## 2. Chart dan KPI

- [ ] 2.1 Buat `resources/js/components/charts/status-bar-chart.tsx`, `complaint-status-chart.tsx`, dan `complaint-category-chart.tsx` di atas `ChartCard` dengan tooltip dan warna token; verifikasi `npm run types:check`.
- [ ] 2.2 Ganti isi `resources/js/pages/dashboard.tsx` dengan dua KPI, tiga chart, dan keadaan kosong sesuai spec; verifikasi halaman tampil tanpa galat konsol.
- [ ] 2.3 Hubungkan klik batang status kost ke `admin.kosts.index` dengan query `status`; pastikan chart aduan tidak memiliki tautan mati; verifikasi klik satu per satu.
- [ ] 2.4 Verifikasi aksesibilitas dan responsif: chart dapat difokuskan dan dioperasikan dengan Tab dan panah, KPI terbaca tanpa grafik, dan tata letak tidak overflow di ponsel.

## 3. Dokumen Functional Requirement V005

- [ ] 3.1 Salin `docs/FunctionalRequirment/functional_requirment.md` versi sekarang ke `docs/FunctionalRequirment/logs/V004-functional_requirment.md` sebagai berkas beku.
- [ ] 3.2 Perluas `FR-DSH-02` di `docs/FunctionalRequirment/functional_requirment.md` sesuai teks di proposal, lalu tandai versi dokumen menjadi V005.
- [ ] 3.3 Tambah baris V005 pada `docs/FunctionalRequirment/release.md` dengan waktu `dd-mm-yyyy:HH:MM WIB`, ringkasan, dan rujukan change ini; verifikasi tidak ada nomor versi lain yang terlewat.

## 4. Pemeriksaan integrasi

- [ ] 4.1 Jalankan `composer test` dan pastikan Pint, PHPStan level 7, serta seluruh test lolos.
- [ ] 4.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`, lalu pastikan ketiganya lolos.
- [ ] 4.3 Uji alur di browser: login admin berakhir di `/admin/dashboard`, KPI dan chart sama dengan data seeder, klik chart kost mendarat di daftar tersaring, dan chart aduan tidak menavigasi.

## Workflow follow-up

- Arsipkan change setelah review dan semua gate hijau.
