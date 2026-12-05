# Tasks

## 1. Route dan controller detail tipe kamar

- [ ] 1.1 Daftarkan `GET /kosts/{kost}/tipe/{roomType}` sebagai `RoomTypeDetailController` dengan `->scopeBindings()` dan nama `kosts.rooms.show`; verifikasi `php artisan route:list --name=kosts.rooms` menampilkan route dengan kedua parameter
- [ ] 1.2 Buat `App\Http\Controllers\Search\RoomTypeDetailController` yang memuat `RoomType` lewat `scopeTampilDetail()` dan `abort(404)` untuk tipe nonaktif, kost nonpublik, atau pemilik nonaktif; verifikasi `tests/Feature/Search/RoomTypeDetailTest.php` membuktikan 200 untuk tipe publik dan 404 untuk tiga kasus tersebut
- [ ] 1.3 Tambahkan eager load `kost.owner`, `kost.facilities`, `kost.kostRules`, `photos`, `facilities`, `rules` dan kirim props Inertia `kost`, `roomType`, `owner`; verifikasi test menegaskan tidak ada query tambahan saat props dirender (mis. `DB::listen` atau minimal sekali jalan)

## 2. Data foto halaman

- [ ] 2.1 Kumpulkan foto dari `$roomType->photos` dan `$kost->photos()->whereNull('room_type_id')`, urutkan `is_primary` lalu `sort_order`, petakan ke `{ url, category }`; verifikasi test memuat satu foto kamar milik tipe ini dan satu foto bangunan level kost, tanpa foto kamar tipe lain
- [ ] 2.2 Sediakan lima foto pertama untuk grid dan tandai indeks overlay `min(4, count-1)`; verifikasi unit test atau test props menegaskan indeks overlay untuk koleksi 6, 3, dan 0 foto

## 3. Tautan WhatsApp

- [ ] 3.1 Hitung `whatsapp_url` di controller dari `owner.whatsapp_number` (normalisasi digit, `0` → `62`) dengan draf `Halo, saya tertarik dengan {kost} - {tipe} ({harga}/bulan). Apakah masih tersedia?`; verifikasi test membandingkan URL `wa.me` yang dihasilkan beserta teks ter-encode
- [ ] 3.2 Kembalikan `whatsapp_url` null saat nomor kosong; verifikasi test memastikan prop null dan halaman tetap 200

## 4. Layanan lokasi sekitar

- [ ] 4.1 Buat `App\Services\NearbyPlaces` dengan `forCoordinates(lat, lng): array`: cache 7 hari berkey koordinat, satu permintaan Geoapify Places dengan filter `circle` radius 1000 m, whitelist kategori, satu tempat terdekat per kategori, potong tiga; verifikasi unit test memakai `Http::fake()` untuk memastikan hasil, urutan, dan batas tiga
- [ ] 4.2 Tangani kunci kosong, non-2xx, timeout, dan hasil kosong sebagai array kosong tanpa exception; verifikasi unit test untuk tiap kasus
- [ ] 4.3 Kirim hasil sebagai prop `nearbyPlaces` dan render section hanya bila tidak kosong; verifikasi test halaman: prop berisi data → section tampil, prop kosong → section tidak tampil

## 5. Filter kota pencarian

- [ ] 5.1 Tambahkan aturan `kota` (`nullable|string|max:255`, string kosong jadi null) dan kembalikan `kota` dari `filters()`; verifikasi `tests/Feature/Search/SearchRequestTest.php` menerima nilai valid dan menolak nilai melebihi 255
- [ ] 5.2 Terapkan `where('kosts.city', $kota)` di `KostSearchController`; verifikasi test baru membuktikan `?kota=Bandung` menyaring hasil dan tetap berlaku saat filter ketersediaan dinyalakan
- [ ] 5.3 Tambahkan chip "Kota: {kota}" yang bisa dihapus di toolbar filter dan pastikan tautan paginasi membawa `kota`; verifikasi test pencarian menegaskan parameter `kota` tetap ada pada tautan halaman

## 6. Halaman dan komponen frontend

- [ ] 6.1 Tambahkan `kosts/*` ke cabang layout `null` di `resources/js/app.tsx`; verifikasi dengan `npm run types:check` dan membuka `/kosts/{kost}/tipe/{roomType}` tanpa layout dashboard
- [ ] 6.2 Buat `resources/js/pages/kosts/show.tsx` dengan hero, identitas tipe kamar, harga per bulan tanpa opsi periode, kamar tersedia, spesifikasi, fasilitas kamar, aturan khusus, catatan, deskripsi kost, fasilitas umum, aturan kost, peta `LeafletMap`, dan breadcrumb `Beranda > Cari Kost > {kota} > {kost} > {tipe}`; verifikasi `npm run types:check` dan pemeriksaan manual di lebar mobile serta desktop
- [ ] 6.3 Buat `detail-gallery.tsx`: grid maksimal lima foto, overlay `Lihat Semua Foto` pada foto terakhir, dialog berkelompok `bangunan/kamar/kamar_mandi/fasilitas_umum` dengan kelompok kosong disembunyikan; verifikasi manual membuka dan menutup dialog tanpa URL berubah
- [ ] 6.4 Buat `other-room-types.tsx` yang merender tipe kamar aktif lain dan menyembunyikan section bila kosong, serta `nearby-places.tsx` yang menyembunyikan section saat data kosong; verifikasi manual pada kost dengan satu dan lebih dari satu tipe aktif
- [ ] 6.5 Buat `whatsapp-button.tsx` dengan ikon SVG WhatsApp inline lokal dan fallback keterangan "Nomor belum tersedia" saat `whatsapp_url` null; verifikasi `npm run check` dan manual bahwa tombol membuka `wa.me` pada tab baru

## 7. Tautan kartu ke detail tipe kamar

- [ ] 7.1 Ganti tautan kartu landing, kartu pencarian, ringkasan marker, dan kartu favorit menjadi route detail memakai `kost_id` + `cheapest_room_type_id` / `favorite_room_type_id`; verifikasi test Landing dan Search yang ada diperbarui dan lolos, dan kost tanpa tipe aktif tetap tanpa tautan
- [ ] 7.2 Regenerasi Wayfinder (`php artisan wayfinder:generate`) dan pastikan tidak ada URL detail yang ditulis manual; verifikasi `npm run types:check` dan `grep` tidak menemukan literal `/kosts/` pada komponen kartu

## 8. Dokumentasi arsitektur

- [ ] 8.1 Perbarui `docs/ARCHITECTURE.md` §5.1 agar route detail menjadi `/kosts/{kost}/tipe/{roomType}`, §5.5 menandai `POST /kosts/{kost}/contact` ditunda, §5.6 mencatat `LeafletMap` di detail tipe kamar; verifikasi bagian tersebut tidak lagi menyebut detail per kost
- [ ] 8.2 Perbarui §6.2 dengan filter `kota`, §6.3 dengan alur `wa.me` langsung tanpa login dan tanpa Ajukan Sewa, §6.4 dengan galeri lima foto dan cakupan foto tipe kamar + level kost; verifikasi deskripsi cocok dengan perilaku yang dibangun
- [ ] 8.3 Perbarui §12 dengan status halaman detail tipe kamar dan kontak WhatsApp langsung, lalu catat bahwa FR-SRC-08 dan FR-KTK-02/03/04/06 memerlukan revisi terpisah; verifikasi §12 menyebut change `add-room-type-detail-page`

## 9. Verifikasi akhir

- [ ] 9.1 Jalankan `composer test` dan perbaiki seluruh kegagalan pint, phpstan level 7, dan Pest
- [ ] 9.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`; perbaiki seluruh kegagalan
- [ ] 9.3 Tinjau diff untuk import rusak, kode mati, dan perubahan di luar scope; verifikasi tidak ada file ERD, FR, migrasi, atau seeder yang berubah