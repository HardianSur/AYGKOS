# Tasks

Prasyarat: M3.2 (halaman detail kost) belum ada. Grup 1-4 dan 6 dapat dikerjakan lebih dulu; grup 5 menunggu M3.2.

## 1. Skema dan model

- [x] 1.1 Buat migration `favorites` dengan `id` uuid, `user_id` dan `room_type_id` uuid ber-foreign key `cascade`, `created_at`, unique `(user_id, room_type_id)`, dan index `(user_id, created_at)`; verifikasi dengan `php artisan migrate:fresh` pada PostgreSQL.
- [x] 1.2 Tambahkan model `Favorite` (`HasUuids`, `const UPDATED_AT = null`, tanpa `SoftDeletes`), relasi `User::favorites()`, `Favorite::roomType()`, `RoomType::favorites()`, dan factory; verifikasi `vendor/bin/phpstan analyse` serta `composer lint:check` lulus.
- [x] 1.3 Tulis tes skema: pasangan favorit ganda ditolak, hapus user atau tipe kamar permanen menghapus favorit lewat cascade, dan `updated_at` tidak ada; verifikasi `php artisan test --filter=Favorite`.

## 2. Ketersediaan dan kueri daftar

- [x] 2.1 Tambahkan scope `RoomType` untuk tampil di detail: `aktif`, kost `disetujui`, pemilik aktif, tipe dan kost tidak terhapus lunak, tanpa syarat `available_rooms`; verifikasi tes menolak tipe nonaktif, kost nonpublik, dan pemilik nonaktif, serta menerima tipe `penuh`.
- [x] 2.2 Implementasikan perhitungan tiga status (`tersedia`, `penuh`, `tidak tersedia`) dari relasi tipe kamar, kost, dan pemilik; verifikasi tes matriks status termasuk tipe nonaktif, tipe terhapus lunak, kost ditangguhkan, kost terhapus lunak, dan pemilik nonaktif.
- [x] 2.3 Implementasikan kueri daftar favorit dengan eager load `roomType` dan `kost` memakai `withTrashed()`, urut terbaru, dan paginasi 12; verifikasi tes memastikan item terhapus lunak tetap tampil tanpa relasi `null` dan jumlah query tidak bertambah per baris.

## 3. Endpoint favorit

- [x] 3.1 Buat `FavoritePolicy`, action tambah/hapus, controller, dan route `GET /favorites`, `POST /favorites/{roomType}`, `DELETE /favorites/{favorite}` di grup `auth`, `verified`, `role:customer`; verifikasi tes: guest ditolak, peran lain ditolak, customer lain tidak dapat menghapus, dan POST ke tipe yang tidak tampil di detail ditolak.
- [x] 3.2 Pastikan tambah favorit idempoten dan tahan balapan: `firstOrCreate` dengan fallback baca ulang saat unique dilanggar; verifikasi tes dua permintaan berurutan hanya menyisakan satu baris.
- [x] 3.3 Verifikasi hapus favorit tetap berhasil ketika tipe kamar atau kost sudah dihapus lunak; verifikasi tes menghapus favorit berstatus `tidak tersedia`.

## 4. Halaman daftar favorit

- [x] 4.1 Buat halaman Inertia `customer/favorites/index` berisi kartu tipe kamar, konteks kost, harga live, status `tersedia`/`penuh`/`tidak tersedia`, aksi hapus favorit, dan paginasi; verifikasi halaman tampil di browser dengan data ketiga status.
- [x] 4.2 Hubungkan aksi tambah/hapus lewat Wayfinder dan perbarui tipe props; verifikasi `php artisan wayfinder:generate`, `npm run types:check`, `npm run check`, dan `npm run build` lulus.
- [x] 4.3 Tulis tes fitur halaman: props memuat tiga status, item tidak tersedia tetap muncul, dan setelah dihapus baris tidak ada lagi; verifikasi `php artisan test --filter=FavoritePage`.
- [x] 4.4 Kirim `favorite_room_type_id` (tipe kamar aktif termurah) dan `favorite_id` pada kartu landing dan pencarian memakai satu query favorit per halaman; verifikasi tes props untuk Customer dan Guest.
- [x] 4.5 Pasang `FavoriteButton` pada kartu landing dan pencarian, dengan ikon aktif saat favorit tersimpan dan dialog login untuk Guest; verifikasi tidak ada aksi favorit untuk peran selain Customer.
- [x] 4.6 Verifikasi halaman di browser: Guest melihat dialog login dari ikon kartu, Customer dapat menyimpan dan menghapus favorit dari kartu, lalu jalankan `npm run check`, `npm run types:check`, dan `npm run build`.
- [x] 4.7 Sederhanakan navbar publik menjadi Beranda, Cari Kost, dan Favorit; tampilkan juga di layar kecil dan arahkan Guest yang memilih Favorit ke login dengan intended URL daftar favorit.
- [x] 4.8 Tambahkan filter tipe kost `Semua`/`Putra`/`Putri`/`Campur` pada daftar favorit lewat query `tipe`; verifikasi tes filter mengembalikan hanya favorit yang cocok.
- [x] 4.9 Tambahkan pilihan checkbox per baris dan hapus sekaligus dengan konfirmasi, plus tombol WhatsApp pemilik dengan pesan awal; verifikasi hanya favorit milik Customer yang terhapus dan tautan `wa.me` ternormalisasi.

## 5. Penanda favorit di detail kost (setelah M3.2)

- [x] 5.1 Kirim `favorite_id` untuk tipe kamar yang tampil dan tipe kamar lain dengan satu query `pluck`; verifikasi tes jumlah query tetap satu untuk banyak tipe kamar.
- [x] 5.2 Pasang aksi favorit pada setiap tipe kamar di halaman detail, dengan guest diarahkan ke login dan kembali ke detail; verifikasi tes fitur redirect guest dan penanda aktif setelah favorit tersimpan.
- [x] 5.3 Verifikasi manual di browser: favorit dari detail muncul di daftar favorit, dan klik kedua tidak menggandakan baris.

## 6. Dokumentasi dan versi

- [x] 6.1 Perbarui `docs/FunctionalRequirment/functional_requirment.md` ke V004 dengan `FR-FAV-01` sampai `FR-FAV-03`; verifikasi kode FR baru tercantum di tabel dan tidak bentrok dengan kode lama.
- [x] 6.2 Bekukan versi lama ke `logs/`: salin FR V003 menjadi `logs/V003-functional_requirment.md` dan ERD V008 menjadi `logs/V008-erd.md`, lalu tandai `Dipensiunkan` pada salinan; buat folder `logs/` bila belum ada dan verifikasi berkasnya ada.
- [x] 6.3 Perbarui `docs/ERD/erd.md` ke V009: tambahkan tabel `favorites`, relasi ke `users` dan `room_types`, aksi `cascade`, indeks unik, dan ketertelusuran FR-FAV; verifikasi tidak ada entitas lain yang berubah.
- [x] 6.4 Tambahkan entri rilis untuk V004 FR dan V009 ERD pada `release.md` (buat berkas bila belum ada); verifikasi entri menyebut versi, tanggal, dan ringkasan perubahan.
- [x] 6.5 Tambahkan fase M3.3 pada `docs/ROADMAP.md` dengan ketergantungan M3.2 dan cakupan favorit tipe kamar; verifikasi tabel ringkasan dan bagian fase konsisten.

## 7. Integrasi dan gate

- [x] 7.1 Jalankan `composer test` dan perbaiki kegagalan; verifikasi pint, phpstan level 7, dan seluruh tes lulus.
- [x] 7.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`; verifikasi ketiganya lulus tanpa warning.
- [x] 7.3 Uji manual alur end-to-end setelah M3.2: customer menambah favorit, menonaktifkan tipe lewat akun pemilik, memastikan status berubah, lalu menghapus favorit.

## Workflow follow-up

- Jalankan `openspec validate add-room-type-favorites --strict` sebelum archive.
- Archive change setelah M3.2 dan seluruh task selesai.
