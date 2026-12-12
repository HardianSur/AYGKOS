# Tasks

## 1. Agregasi angka dashboard

- [x] 1.1 Isi `Admin\DashboardController` dengan query hitungan kost per status seluruh pengguna, kelima status selalu terisi nol, kost terhapus lunak tidak dihitung; verifikasi test membandingkan `kostStatusCounts`.
- [x] 1.2 Implementasi query hitungan aduan per status dan per kategori, dengan nilai nol untuk status/kategori tanpa aduan; verifikasi test membandingkan `complaintStatusCounts` dan `complaintCategoryCounts`.
- [x] 1.3 Implementasi query jumlah kamar tersedia sebagai penjumlahan `available_rooms` tipe kamar `aktif` pada kost yang belum dihapus, tanpa memandang status verifikasi; verifikasi test memastikan tipe nonaktif dan kost terhapus tidak ikut dijumlahkan.
- [x] 1.4 Implementasi query pengguna per peran lewat `Role::withCount('users')` terurut nama, sehingga peran tanpa akun tampil nol; verifikasi test memastikan peran yang baru ditambahkan ikut tampil tanpa perubahan controller.
- [x] 1.5 Turunkan KPI `pendingKosts`, `newComplaints`, dan `availableRooms` dari hasil query tanpa query tambahan; verifikasi test memastikan ketiganya sesuai fixture.
- [x] 1.6 Tambah parsing periode per chart (`kost_*`, `aduan_*`, `kategori_*`, `pengguna_*`, format `Y-m-d`, akhir hari untuk `sampai`) dan terapkan `whereBetween('created_at', ...)` pada query chart terkait; nilai tidak valid atau rentang terbalik diabaikan pada chart itu saja; verifikasi test untuk rentang sah, satu batas, tanggal tidak valid, dan rentang terbalik.
- [x] 1.7 Tambah test akses: Admin aktif mendapat 200 dan komponen `dashboard`, Customer dan Pemilik Kost mendapat 403; verifikasi `php artisan test --filter=Dashboard`.

## 2. Chart, KPI, dan penyaring

- [x] 2.1 Buat `resources/js/components/charts/status-bar-chart.tsx`, `complaint-status-chart.tsx`, `complaint-category-chart.tsx`, dan `role-bar-chart.tsx` di atas `ChartCard` dengan tooltip dan warna token; verifikasi `npm run types:check`.
- [x] 2.2 Ganti isi `resources/js/pages/dashboard.tsx` dengan tiga KPI, empat chart, penyaring periode, dan keadaan kosong sesuai spec; verifikasi halaman tampil tanpa galat konsol.
- [x] 2.3 Hubungkan klik batang status kost ke `admin.kosts.index` dengan query `status`; pastikan chart aduan dan chart pengguna tidak memiliki tautan mati; verifikasi klik satu per satu.
- [x] 2.4 Pasang penyaring periode sebagai satu tombol di kanan atas setiap kartu chart yang membuka panel rentang cepat dan kalender; Terapkan memakai kunjungan Inertia berquery string agar hasil dapat dibagikan lewat URL dan filter chart lain tetap dipertahankan, Batal menutup tanpa mengubah query, dan ponsel memakai dialog; verifikasi muat ulang URL mempertahankan filter.
- [x] 2.5 Beri label "saat ini" pada KPI kamar tersedia, chip "sesuai filter" pada KPI kost dan aduan saat chart terkait disaring, serta teks bantuan yang menyebutkan angka dihitung dari tanggal pengajuan/pembuatan.
- [x] 2.6 Verifikasi aksesibilitas dan responsif: chart dapat difokuskan dan dioperasikan dengan Tab dan panah, KPI terbaca tanpa grafik, tombol penyaring berlabel unik dan panelnya dapat ditutup dengan Escape, target sentuh minimal 44 px, dan tata letak tidak overflow di ponsel.
- [x] 2.7 Hapus item sidebar "Admin" tanpa menghapus menu Dashboard, Verifikasi Kost, Aduan, Pengguna, Fasilitas, dan Peraturan; verifikasi route dashboard tetap dapat dibuka dari menu Dashboard.
- [x] 2.8 Pastikan fokus batang chart tidak hilang saat tooltip papan ketik dirender dengan memindahkan state fokus ke `ChartFocusCanvas`; sembunyikan tooltip Recharts selama batang fokus, lalu verifikasi Tab, panah, Enter, dan nama aksesibel batang.

## 3. Dokumen Functional Requirement V008

- [x] 3.1 Salin `docs/FunctionalRequirment/functional_requirment.md` versi sekarang (V008) ke `docs/FunctionalRequirment/logs/V008-functional_requirment.md` sebagai berkas beku dan isi waktu pensiunnya.
- [x] 3.2 Perluas `FR-DSH-02` di `docs/FunctionalRequirment/functional_requirment.md` agar menyebut penyaring per chart, lalu tandai versi dokumen menjadi V009; pastikan `FR-ADM-REP-01` dan `FR-ADM-REP-02` tetap tanpa perubahan teks karena sudah mencakup isi laporan.
- [x] 3.3 Tambah baris V009 pada `docs/FunctionalRequirment/release.md` dengan waktu `dd-mm-yyyy:HH:MM WIB`, ringkasan, dan rujukan change ini; perbarui waktu pensiun V008.

## 4. Pemeriksaan integrasi

- [x] 4.1 Jalankan `composer test` dan pastikan Pint, PHPStan level 7, serta seluruh test lolos.
- [x] 4.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`, lalu pastikan ketiganya lolos.
- [x] 4.3 Uji alur di browser: login admin berakhir di `/admin/dashboard`, sidebar tanpa item "Admin", KPI dan chart sama dengan data seeder, klik chart kost mendarat di daftar tersaring, chart aduan tidak menavigasi, filter tiap chart hanya mengubah chart itu (serta KPI terkait), filter chart lain tetap dipertahankan, kamar tersedia tidak berubah, dan panel filter berfungsi di desktop maupun ponsel.

## Workflow follow-up

- Arsipkan change setelah review dan semua gate hijau.
