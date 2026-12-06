# Tasks

## 1. Agregasi angka dashboard

- [ ] 1.1 Isi `Admin\DashboardController` dengan query hitungan kost per status seluruh pengguna, kelima status selalu terisi nol, kost terhapus lunak tidak dihitung; verifikasi test membandingkan `kostStatusCounts`.
- [ ] 1.2 Implementasi query hitungan aduan per status dan per kategori, dengan nilai nol untuk status/kategori tanpa aduan; verifikasi test membandingkan `complaintStatusCounts` dan `complaintCategoryCounts`.
- [ ] 1.3 Implementasi query jumlah kamar tersedia sebagai penjumlahan `available_rooms` tipe kamar `aktif` pada kost yang belum dihapus, tanpa memandang status verifikasi; verifikasi test memastikan tipe nonaktif dan kost terhapus tidak ikut dijumlahkan.
- [ ] 1.4 Implementasi query pengguna per peran lewat `Role::withCount('users')` terurut nama, sehingga peran tanpa akun tampil nol; verifikasi test memastikan peran yang baru ditambahkan ikut tampil tanpa perubahan controller.
- [ ] 1.5 Turunkan KPI `pendingKosts`, `newComplaints`, dan `availableRooms` dari hasil query tanpa query tambahan; verifikasi test memastikan ketiganya sesuai fixture.
- [ ] 1.6 Tambah parsing `dari`/`sampai` (format `Y-m-d`, akhir hari untuk `sampai`) dan terapkan `whereBetween('created_at', ...)` pada query kost, aduan, dan pengguna; nilai tidak valid atau rentang terbalik diabaikan seluruhnya; verifikasi test untuk rentang sah, tanggal tidak valid, dan rentang terbalik.
- [ ] 1.7 Tambah test akses: Admin aktif mendapat 200 dan komponen `dashboard`, Customer dan Pemilik Kost mendapat 403; verifikasi `php artisan test --filter=Dashboard`.

## 2. Chart, KPI, dan penyaring

- [ ] 2.1 Buat `resources/js/components/charts/status-bar-chart.tsx`, `complaint-status-chart.tsx`, `complaint-category-chart.tsx`, dan `role-bar-chart.tsx` di atas `ChartCard` dengan tooltip dan warna token; verifikasi `npm run types:check`.
- [ ] 2.2 Ganti isi `resources/js/pages/dashboard.tsx` dengan tiga KPI, empat chart, penyaring periode, dan keadaan kosong sesuai spec; verifikasi halaman tampil tanpa galat konsol.
- [ ] 2.3 Hubungkan klik batang status kost ke `admin.kosts.index` dengan query `status`; pastikan chart aduan dan chart pengguna tidak memiliki tautan mati; verifikasi klik satu per satu.
- [ ] 2.4 Pasang penyaring periode di atas KPI sebagai dua input tanggal dengan tombol terapkan dan reset, memakai kunjungan Inertia berquery string agar hasil dapat dibagikan lewat URL; verifikasi muat ulang URL mempertahankan filter.
- [ ] 2.5 Beri label "saat ini" pada KPI kamar tersedia ketika filter aktif, dan teks bantuan yang menyebutkan angka dihitung dari tanggal pengajuan/pembuatan; verifikasi label muncul dan hilang sesuai filter.
- [ ] 2.6 Verifikasi aksesibilitas dan responsif: chart dapat difokuskan dan dioperasikan dengan Tab dan panah, KPI terbaca tanpa grafik, input tanggal berlabel, dan tata letak tidak overflow di ponsel.

## 3. Dokumen Functional Requirement V005

- [ ] 3.1 Salin `docs/FunctionalRequirment/functional_requirment.md` versi sekarang ke `docs/FunctionalRequirment/logs/V004-functional_requirment.md` sebagai berkas beku.
- [ ] 3.2 Perluas `FR-DSH-02` di `docs/FunctionalRequirment/functional_requirment.md` sesuai teks di proposal, lalu tandai versi dokumen menjadi V005; pastikan `FR-ADM-REP-01` dan `FR-ADM-REP-02` tetap tanpa perubahan teks karena sudah mencakup isi laporan.
- [ ] 3.3 Tambah baris V005 pada `docs/FunctionalRequirment/release.md` dengan waktu `dd-mm-yyyy:HH:MM WIB`, ringkasan, dan rujukan change ini; verifikasi tidak ada nomor versi lain yang terlewat.

## 4. Pemeriksaan integrasi

- [ ] 4.1 Jalankan `composer test` dan pastikan Pint, PHPStan level 7, serta seluruh test lolos.
- [ ] 4.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`, lalu pastikan ketiganya lolos.
- [ ] 4.3 Uji alur di browser: login admin berakhir di `/admin/dashboard`, KPI dan chart sama dengan data seeder, klik chart kost mendarat di daftar tersaring, chart aduan tidak menavigasi, dan filter periode mengubah kost/aduan/pengguna tetapi tidak kamar tersedia.

## Workflow follow-up

- Arsipkan change setelah review dan semua gate hijau.
