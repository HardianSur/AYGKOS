# Tasks

## 1. Rute dan validasi parameter

- [x] 1.1 Tambahkan rute publik `GET /kosts` bernama `kosts.index` ke `routes/web.php` di luar grup middleware auth, lalu jalankan `php artisan route:list --name=kosts.index` dan pastikan rutenya tampil tanpa middleware `auth`.
- [x] 1.2 Buat `App\Http\Requests\Search\SearchKostsRequest` yang memvalidasi `lokasi` (string, maks 255), `lat`/`lng` (numeric, wajib berpasangan, lintang -90..90, bujur -180..180), `harga_min`/`harga_max` (integer minimal 0, `harga_min` tidak boleh melebihi `harga_max`), `tipe` (`in:putra,putri,campur`), `urut` (`in:terdekat,termurah,termahal,terbaru`), `tersedia` (boolean), `fasilitas_umum`, `fasilitas_kamar`, `aturan_kost`, `aturan_kamar` (masing-masing `array` berisi UUID yang ada pada master dengan `scope` yang sesuai), dan `page` (integer minimal 1). Verifikasi: `openspec validate` tetap lolos dan tes 1.4 hijau.
- [x] 1.3 Turunkan `urut=terdekat` menjadi `terbaru` ketika `lat`/`lng` tidak ada. Verifikasi: tes pada 1.4 kasus "terdekat tanpa lokasi" hijau.
- [x] 1.4 Tulis `tests/Feature/Search/SearchRequestTest.php`: permintaan dengan `lat` tanpa `lng` ditolak 422, `harga_min` lebih besar dari `harga_max` ditolak, `tipe` atau `urut` di luar daftar ditolak, UUID fasilitas yang tidak ada di master ditolak, dan `urut=terdekat` tanpa lokasi tetap 200. Jalankan `./vendor/bin/pest tests/Feature/Search/SearchRequestTest.php` dan pastikan hijau.

## 2. Scope dan agregat pada model

- [x] 2.1 Tambahkan `Kost::scopeTampilPublik()` di `app/Models/Kost.php`: `status = disetujui`, owner `is_active`, dan `whereHas('roomTypes', status aktif & available_rooms > 0)`. Verifikasi: tes 2.3 hijau.
- [x] 2.2 Tambahkan helper privat di `Kost` untuk dua subquery agregat tipe kamar aktif (`min_price` = `min(price_per_month)`, `available_rooms` = `sum(available_rooms)`), dikembalikan sebagai array seleksi agar satu definisi dipakai untuk kolom, filter, dan urutan. Verifikasi: tes 2.3 dan tes grup 4 hijau.
- [x] 2.3 Tulis `tests/Feature/Search/SearchVisibilityTest.php`: kost `menunggu_verifikasi` tidak tampil, kost milik owner nonaktif tidak tampil, kost tanpa tipe aktif tidak tampil, kost yang hanya punya tipe aktif ber-`available_rooms` nol tidak tampil, dan kost lembut-terhapus tidak tampil. Jalankan `./vendor/bin/pest tests/Feature/Search/SearchVisibilityTest.php` dan pastikan hijau.

## 3. Kontroler pencarian, radius, dan urutan

- [x] 3.1 Buat `App\Http\Controllers\Search\KostSearchController@index` yang mengembalikan `Inertia::render('search', ...)` dengan props: halaman paginasi `kosts`, `markers`, `filters` (nilai filter aktif untuk mengisi form), `facilities`/`rules` per scope, `geoapifyKey`, dan `markerLimit`. Verifikasi: tes 3.5 dan 4.4 hijau.
- [x] 3.2 Terapkan radius maksimum terpilih pada query dasar: bounding box kasar pada `latitude` dan `longitude` (1 derajat lintang ≈ 111,32 km; selisih bujur dibagi `cos(lintang)`), lalu syarat Haversine `<= radius` sebagai penentu akhir. Verifikasi: tes 3.5 dan 9.1 hijau.
- [x] 3.3 Terapkan urutan: `terdekat` memakai ekspresi Haversine menaik, `termurah`/`termahal` memakai agregat `min_price`, `terbaru` memakai `created_at` menurun; default `terdekat` bila lokasi ada, selain itu `terbaru`. Verifikasi: tes 3.5 hijau.
- [x] 3.4 Bangun `markers` dari klon query dasar yang dipangkas kolomnya dengan `limit(200)`, berisi `id`, `latitude`, `longitude`, `name`, `price_from`, dan `url`; kirim juga penanda ketika hasil terpotong. Pagina daftar memakai `paginate(12)->withQueryString()`. Verifikasi: tes 3.5 hijau.
- [x] 3.5 Tulis `tests/Feature/Search/SearchRadiusAndSortTest.php`: kost tepat 10 km tetap muncul, kost 10,5 km tidak muncul, urutan default terbaru tanpa lokasi, urutan default terdekat dengan lokasi, `termurah`/`termahal` mengikuti harga mulai, dan `terdekat` diabaikan tanpa lokasi. Jalankan `./vendor/bin/pest tests/Feature/Search/SearchRadiusAndSortTest.php` dan pastikan hijau.

## 4. Filter harga, tipe, ketersediaan, dan empat grup

- [x] 4.1 Terapkan filter rentang harga pada agregat `min_price`, tipe kost pada kolom `type`, dan ketersediaan pada keberadaan tipe aktif dengan `available_rooms > 0`. Verifikasi: tes 4.4 hijau.
- [x] 4.2 Terapkan empat grup filter: fasilitas umum dan aturan kost lewat `whereHas` per ID pada relasi tingkat kost; fasilitas kamar dan aturan kamar lewat satu `whereHas('roomTypes', aktif)` per ID terpilih, masing-masing memuat `whereHas` relasi kamar untuk pilihan itu sehingga pilihan berbeda boleh terpenuhi tipe kamar berbeda. Grup kosong tidak menambah klausa. Verifikasi: tes 4.4 hijau.
- [x] 4.3 Pastikan filter tidak menimbulkan N+1: eager-load foto utama dan fasilitas kartu, dan agregat dihitung di SQL. Verifikasi: jumlah query pada tes 4.4 stabil ketika jumlah hasil bertambah dua kali lipat.
- [x] 4.4 Tulis `tests/Feature/Search/SearchFilterTest.php`: harga mulai 700000 lolos rentang 500000–1000000 sementara kost dengan harga mulai 450000 tidak; dua fasilitas umum tercentang hanya memuat kost yang punya keduanya; fasilitas kamar dicocokkan pada tipe aktif dan tipe nonaktif tidak dihitung; aturan kost dan aturan kamar cocok pada tingkatnya masing-masing; grup kosong tidak menyaring; kombinasi dua grup memakai AND. Jalankan `./vendor/bin/pest tests/Feature/Search/SearchFilterTest.php` dan pastikan hijau.

## 5. Halaman pencarian dan panel filter

- [x] 5.1 Buat `resources/js/pages/search.tsx` dengan `Page.layout = { breadcrumbs: [...] }`, merender `Head`, `LandingNavbar` (`showRecommendations={false}`), panel filter, daftar kartu, peta, pagination, dan footer publik; tambahkan nama `search` ke cabang layout `null` pada `resources/js/app.tsx` bersama `landing`. Verifikasi: `npm run types:check` lolos dan halaman terbuka di browser. Catatan: karena `search` ada di cabang layout `null`, halaman memasang `LandingNavbar` dan footer sendiri (meniru `landing.tsx`); `Page.layout` bawaan aplikasi tidak dipakai di cabang ini.
- [x] 5.2 Buat panel filter dengan empat grup terpisah (fasilitas umum, fasilitas kamar, aturan kost, aturan kamar) dari props, rentang harga, tipe, ketersediaan, dan pemilih urutan; kirim lewat `router.get('/kosts', ...)` dengan `preserveState` dan `preserveScroll`. Verifikasi: memilih filter mengubah query string dan hasil, dan `npm run check` lolos.
- [x] 5.3 Di mobile, panel filter dibuka lewat `Dialog`/`Sheet` dengan tombol "Filter"; di desktop tampil di kolom kiri bersama daftar. Verifikasi: diperiksa di lebar 375px dan 1280px. Catatan: setelah review UI mengikuti referensi, panel filter dipakai sebagai `Dialog` terpusat pada semua lebar layar (judul, Reset, dan tombol "Tampilkan N kost"), sehingga hasil dan peta memakai seluruh ruang halaman. Pada mobile daftar dan peta dipisah tab "Daftar"/"Peta".
- [x] 5.4 Buat kartu hasil yang memakai ulang `LandingKostCard` dan tautan detail lewat nama rute `kosts.show`; bila rute itu belum ada, arahkan ke `home()` dengan komentar `ponytail:` yang menyebut rute akhir dan catat di tasks change detail. Verifikasi: kartu menampilkan foto, nama, kota, tipe, harga mulai, jumlah kamar, dan tautan yang dapat diklik. Catatan: setelah review UI mengikuti referensi, kartu memakai `SearchResultCard` sendiri karena butuh tipe kost, chip aturan, jarak, dan penanda fasilitas/aturan yang sedang difilter; payload kartu ditambah `rules`, `rules_count`, `facilities_count`, dan `distance_label`.
- [x] 5.5 Tampilkan pesan hasil kosong beserta saran memperluas kriteria dan pagination yang membawa seluruh filter. Verifikasi: pencarian tanpa hasil menampilkan pesan, bukan kartu palsu; halaman kedua mempertahankan filter.

## 6. Peta dan autocomplete

- [x] 6.1 Tambahkan prop opsional `onMarkerClick?: (id: string | number) => void` ke `resources/js/components/map/leaflet-map.tsx`, dipasang lewat `marker.on('click', ...)`; perilaku lama tetap ketika prop tidak diberikan. Verifikasi: `npm run types:check` lolos dan peta pemilihan titik pada form Pemilik Kost tetap berfungsi.
- [x] 6.2 Pasang `LeafletMap` di halaman pencarian dengan `markers` dari props, `center`/`radiusKm` saat lokasi dipilih, dan ringkasan kost (nama, harga mulai, tautan detail) di panel samping saat marker diklik. Tampilkan keterangan ketika jumlah titik dibatasi 200. Verifikasi: 30 hasil memunculkan 30 titik walau daftar 12 kartu; hasil lebih dari 200 memunculkan keterangan batas.
- [x] 6.3 Pakai ulang `LocationAutocomplete` pada panel filter untuk memilih lokasi; pilihan menulis `lokasi`, `lat`, `lng` ke query string. Verifikasi: memilih saran lokasi lalu menjalankan pencarian menyaring hasil ke radius maksimum terpilih dan menggambar lingkaran radius.

## 7. Panel hero landing

- [x] 7.1 Ubah `resources/js/components/landing/landing-search-panel.tsx` menjadi aktif: `LocationAutocomplete` untuk isian lokasi, tombol tipe yang dapat dipilih, dan tombol kirim yang mengarah ke `/kosts` dengan parameter `lokasi`, `lat`, `lng`, dan `tipe`; hapus teks "Pencarian kost segera hadir" dan atribut `disabled`.
- [x] 7.2 Ubah tautan `Cari Kost` pada `resources/js/components/landing/landing-navbar.tsx` agar menuju rute pencarian lewat `Link` Inertia, bukan anchor `#cari-kost`. Verifikasi: klik tautan membuka `/kosts`.
- [x] 7.3 Perbarui `tests/Feature/LandingTest.php`: panel pencarian tidak lagi memuat teks "segera hadir", dan tombol kirim mengarah ke rute pencarian. Jalankan `./vendor/bin/pest tests/Feature/LandingTest.php` dan pastikan hijau.

## 8. Pemeriksaan akhir

- [x] 8.1 Regenerate Wayfinder (`php artisan wayfinder:generate`) dan pastikan helper rute pencarian tersedia tanpa mengedit `resources/js/{actions,routes,wayfinder}` manual. Verifikasi: `npm run types:check` lolos.
- [x] 8.2 Jalankan `composer test` dan pastikan hijau (Pint, PHPStan level 7, seluruh tes Pest, termasuk `tests/Feature/Search/`).
- [x] 8.3 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`, lalu perbaiki setiap kegagalan.
- [x] 8.4 Buka `/kosts` di browser: tanpa filter, dengan lokasi, dengan filter empat grup, urutan ganti, halaman kedua, dan hasil kosong; jalankan `diag` `browser_events` dan `request` `lenses` untuk memastikan tidak ada galat JavaScript maupun N+1 pada permintaan yang diuji.

## 9. Radius terpilih dan penanda lokasi

- [x] 9.1 `SearchKostsRequest`: konstanta `RADIUS_OPTIONS = [1, 2, 3, 5, 10]` dan `DEFAULT_RADIUS_KM = 1`, aturan `radius` (`nullable`, `integer`, `in`), helper `radius()`, dan `filters.radius`. Verifikasi: tes 9.3 hijau.
- [x] 9.2 `KostSearchController`: `applyRadius` menerima `$radiusKm` dan memakainya pada bounding box serta Haversine; radius datang dari request, bukan konstanta. Verifikasi: tes 9.3 hijau.
- [x] 9.3 `SearchRequestTest`: radius 0/4/6/11 ditolak 422, radius 2 diterima dan masuk `filters.radius`, serta tanpa radius bernilai 1. `SearchRadiusAndSortTest`: tes lama memakai `radius=10` eksplisit, ditambah tes bawaan 1 km, pilihan 2/5/10 km, dan radius terbawa pada tautan halaman 2.
- [x] 9.4 Frontend: `SearchFilters.radius`, `search-params` menulis `radius` hanya bila lokasi ada dan bukan bawaan, `activeFilterCount` menghitungnya; grup chip "Jarak maksimum" 1/2/3/5/10 km di panel filter, nonaktif tanpa lokasi.
- [x] 9.5 Copy dinamis: toolbar "Hasil dalam radius {radius} km", empty state menyarankan memperbesar radius, badge peta "{n} titik kost · radius {r} km" beserta legenda origin.
- [x] 9.6 `LeafletMap`: penanda origin berbentuk cincin ember yang tidak interaktif dan berbeda dari pin kost, `fitBounds` memakai radius terpilih dengan `maxZoom` 16, dan `radiusKm` tidak lagi memicu pemasangan ulang instance peta. Verifikasi: peta browser 9.9.
- [x] 9.7 Dokumen: spec delta `search/kost-search` dan `platform/map-geocoding`, design/proposal, FR V003, `logs/V002-functional_requirment.md`, `release.md`, `ARCHITECTURE.md`, dan `ROADMAP.md`.
- [x] 9.8 Jalankan `composer test`, `npm run check`, `npm run types:check`, dan `npm run build`.
- [x] 9.9 Verifikasi browser 1440 dan 390: bawaan 1 km, ganti radius 2/5/10 mengubah jumlah hasil dan lingkaran, origin marker terpisah dari pin kost, hapus lokasi menghilangkan lingkaran/origin, tanpa galat konsol dan tanpa N+1 baru.

## Workflow follow-up

- Arsipkan change setelah review proyek terpenuhi.
- Verifikasi hasil arsip: spec `search/kost-search` baru ada, `landing/home`, `domain/kost-catalog`, dan `platform/map-geocoding` memuat delta yang diterapkan.
- Saat change halaman detail (`FR-SRC-08`) dibuat, ganti tautan sementara pada kartu dan ringkasan marker ke rute detail yang sebenarnya lalu hapus komentar `ponytail:`.