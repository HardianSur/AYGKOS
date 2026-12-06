# Tasks

## 1. Agregasi angka dashboard

- [ ] 1.1 Isi `Owner\DashboardController` dengan query hitungan kost per status: kelima status selalu terisi nol, hanya kost milik pengguna dan belum terhapus; verifikasi test membandingkan props `statusCounts` dengan fixture.
- [ ] 1.2 Implementasi query kamar gabungan `kosts` disetujui dan `room_types` aktif non-deleted, menghasilkan `roomTotals` dan baris `occupancy` berisi total, tersedia, terisi, dan persentase bulat; verifikasi test memeriksa `occupied = total - available` dan `occupancy_pct`.
- [ ] 1.3 Tambah test batas cakupan: kost `menunggu_verifikasi`, kost `ditolak`, tipe kamar nonaktif, tipe kamar terhapus, dan kost pemilik lain tidak memengaruhi angka.
- [ ] 1.4 Tambah test urutan dan keadaan kosong: baris diurutkan nama kost lalu nama tipe kamar, owner tanpa kost mendapat lima angka nol, dan owner tanpa kost disetujui mendapat daftar kamar kosong.

## 2. Saringan status daftar kost

- [ ] 2.1 Tambah pembacaan parameter `status` di `Owner\KostController@index` dengan `when(in_array(...))`; verifikasi test daftar tersaring hanya memuat status yang diminta.
- [ ] 2.2 Tambah test bahwa saringan tidak membuka kost pemilik lain dan nilai status tak dikenal tetap menampilkan daftar penuh tanpa galat; verifikasi `php artisan test --filter=Kost`.

## 3. Chart dan tabel dashboard

- [ ] 3.1 Buat `resources/js/components/charts/status-bar-chart.tsx`, `room-availability-chart.tsx`, dan `occupancy-chart.tsx` di atas `ChartCard`, dengan tooltip, warna status, dan segmen stacked tersedia/terisi; verifikasi `npm run types:check`.
- [ ] 3.2 Ganti isi `resources/js/pages/owner/dashboard.tsx` dengan tiga panel chart, tabel keterisian, tautan Ajukan Kost, dan keadaan kosong sesuai spec; verifikasi halaman tampil tanpa galat konsol.
- [ ] 3.3 Hubungkan interaksi: klik batang status membuka `owner.kosts.index` dengan query `status`, klik batang tipe kamar membuka halaman tipe kamar kost terkait; verifikasi klik satu per satu.
- [ ] 3.4 Verifikasi aksesibilitas dan responsif: chart dapat difokuskan dan dioperasikan dengan Tab dan panah, tabel dapat digulir horizontal di ponsel, dan warna mengikuti mode terang serta gelap.
- [ ] 3.5 Jalankan `npm run build` dan catat ukuran bundle yang dihasilkan.

## 4. Pemeriksaan integrasi

- [ ] 4.1 Jalankan `composer test` dan pastikan Pint, PHPStan level 7, serta seluruh test lolos.
- [ ] 4.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`, lalu pastikan ketiganya lolos.
- [ ] 4.3 Uji alur di browser: login owner berakhir di `/owner/dashboard`, angka sama dengan data seeder, chart dan tabel menampilkan angka identik, dan tautan chart mendarat di halaman yang benar.

## Workflow follow-up

- Arsipkan change setelah review dan semua gate hijau.
