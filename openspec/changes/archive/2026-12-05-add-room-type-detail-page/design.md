# Design

## Context

Lihat `proposal.md`. Keadaan yang membentuk rancangan:

- `RoomType` sudah punya `scopeTampilDetail()` (status `aktif`, kost `disetujui`, pemilik aktif) dan `SoftDeletes`. `Kost::scopeTampilPublik()` lebih ketat karena mensyaratkan `available_rooms > 0`, sehingga tidak cocok untuk halaman detail tipe kamar yang penuh.
- `photos` menyimpan `room_type_id` nullable: foto level kost bernilai null, foto kamar terikat tipe kamar. `Kost::photos()` mengembalikan semuanya, jadi pemisahan harus eksplisit.
- `config/services.php` sudah menyediakan `geoapify.key` dari `GEOAPIFY_API_KEY`; halaman landing sudah menerima prop `geoapifyKey` untuk peta Leaflet.
- `resources/js/app.tsx` meresolusi layout dari nama halaman; halaman publik berada di cabang `null` dan merender `LandingNavbar` sendiri.
- Helper Wayfinder adalah hasil generate; route baru harus di-generate ulang, tidak ditulis manual.
- Pencarian sudah menyimpan seluruh filter pada query string dan mempertahankannya saat paginasi; hanya `kota` yang belum ada.

## Goals / Non-Goals

**Goals:**

- Satu halaman per tipe kamar dengan data nyata, tanpa tabel atau kolom baru.
- Galeri, tipe kamar lain, dan lokasi sekitar gagal dengan tenang: bagian yang tidak punya data tidak dirender, halaman utama tetap tampil.
- Menjaga perilaku pencarian yang ada; filter kota menumpang mekanisme filter yang sudah berjalan.

**Non-Goals:**

- Tidak membuat halaman level kost yang memuat seluruh tipe kamar.
- Tidak menambah tabel `nearby_places`, form pemilik, atau penyuntingan tempat sekitar.
- Tidak mengimplementasikan Ajukan Sewa, login Guest, atau pencatatan kontak di server.
- Tidak mengubah skema, migrasi, ERD, atau seeder demo pada perubahan ini.

## Decisions

### Route dan pengikatan model

`GET /kosts/{kost}/tipe/{roomType}` → `App\Http\Controllers\Search\RoomTypeDetailController` (invokable), nama `kosts.rooms.show`, dengan `->scopeBindings()`. Laravel memetakan parameter `roomType` ke relasi `roomTypes` pada `Kost`, jadi pasangan kost/tipe yang tidak cocok otomatis 404.

Controller lalu memeriksa `RoomType::tampilDetail()->findOrFail($roomType->id)` (atau `abort_unless` pada hasil scope) agar tipe nonaktif, kost nonpublik, dan pemilik nonaktif juga 404. Alternatif `findOrFail` tanpa scope ditolak karena akan membocorkan tipe nonaktif; alternatif route datar `/kosts/{roomType}` ditolak karena kehilangan pemeriksaan kepemilikan dan konteks kost di URL.

### Query halaman

Satu query utama dengan eager load: `kost.owner`, `kost.facilities`, `kost.kostRules`, `photos`, `facilities`, `rules`. Foto halaman dikumpulkan dari dua sumber:

```text
$roomType->photos                                   // kamar, kamar_mandi
$kost->photos()->whereNull('room_type_id')          // bangunan, fasilitas_umum
```

Dijadikan satu koleksi, diurutkan `is_primary` lalu `sort_order`, dan dipetakan ke bentuk `{ url, category }`. `Kost::photos()` tidak diubah agar pemakaian lain tidak terpengaruh.

Tipe kamar lain: `$kost->roomTypes()->tampilDetail()->whereKeyNot($roomType->id)->with('photos')->get()`, lalu props ringkas (id, nama, harga, kamar tersedia, foto utama).

### Galeri dan dialog

Lima foto pertama mengisi grid; overlay `Lihat Semua Foto` menempel pada elemen terakhir (indeks `min(4, count-1)`) sehingga tetap muncul walau foto kurang dari lima. Dialog memakai `Dialog` Radix yang sudah ada di `components/ui/dialog.tsx`; isinya mengelompokkan koleksi foto yang sama berdasarkan `category` dengan urutan tetap `bangunan`, `kamar`, `kamar_mandi`, `fasilitas_umum`. Kelompok kosong dilewati. Tidak ada state URL, jadi tidak ada route atau query tambahan.

Tanpa foto sama sekali, galeri diganti placeholder abu-abu tanpa overlay. Alternatif halaman galeri terpisah ditolak karena mengubah URL dan menambah route.

### Lokasi sekitar

`App\Services\NearbyPlaces` dengan satu metode `forCoordinates(float $lat, float $lng): array`.

```text
cache key = nearby:v2:{lat}:{lng}   (7 hari, versi kunci naik saat bentuk data berubah)
GET https://api.geoapify.com/v2/places
   categories=<whitelist dipisah koma>
   filter=circle:{lng},{lat},1000
   bias=proximity:{lng},{lat}
   limit=40
   apiKey=config('services.geoapify.key')
-> kelompokkan feature per kategori whitelist
-> ambil satu terdekat tiap kategori (properties.distance)
-> urutkan jarak, potong 3
```

Whitelist: `public_transport`, `commercial.supermarket`, `healthcare.hospital`, `catering.restaurant`, `education.university`. Kunci cache memuat koordinat, jadi kost berbeda tidak berbagi hasil. Key API kosong, respons non-2xx, timeout, atau koleksi kosong mengembalikan array kosong tanpa melempar; section tidak dirender. Alternatif tabel `nearby_places` ditolak karena menambah beban pemilik dan migrasi untuk data yang bisa diturunkan.

Permintaan eksternal dibungkus `Http::timeout(3)->retry(1, 200)` agar satu penyedia lambat tidak menahan halaman lama.

### Kontak WhatsApp

Prop server `whatsapp_url` dihitung di controller: ambil `kost.owner.whatsapp_number`, buang karakter non-digit, ubah awalan `0` menjadi `62`; bila kosong, prop bernilai null dan tombol diganti keterangan "Nomor belum tersedia". Teks draf: `Halo, saya tertarik dengan {nama kost} - {nama tipe kamar} ({harga}/bulan). Apakah masih tersedia?`, di-`urlencode`. Ikon memakai SVG WhatsApp inline lokal; tidak menambah paket ikon.

### Filter kota

`SearchKostsRequest` menambah aturan `kota` (`nullable|string|max:255`, string kosong dinormalisasi null), `filters()` mengembalikan `kota`, `KostSearchController` menambah `when($kota, fn ($q) => $q->where('kosts.city', $kota))`. Exact match dipakai karena tautan kota berasal dari `kosts.city` halaman detail, sehingga minimal satu kost pasti cocok. Chip "Kota: {kota}" yang bisa dihapus ditambahkan ke toolbar filter agar penyaringan terlihat.

### Tautan kartu

Kartu landing, kartu pencarian, ringkasan marker, dan kartu favorit menautkan ke `route('kosts.rooms.show', [kost, roomType])` memakai `favorite_room_type_id` / `cheapest_room_type_id` yang sudah tersedia. Bila sebuah kost tidak punya tipe aktif, kartu tidak ditautkan ke detail (tetap tanpa tautan).

### Halaman frontend

`resources/js/pages/kosts/show.tsx` masuk cabang layout `null` di `app.tsx`, merender `LandingNavbar` dan footer publik seperti `search.tsx`. Komponen baru di `resources/js/components/kost/`: `detail-gallery.tsx`, `other-room-types.tsx`, `nearby-places.tsx`, `whatsapp-button.tsx`. Props galeri, tipe lain, dan lokasi sekitar sudah dihitung server; React tidak memanggil penyedia eksternal.

## Risks / Trade-offs

- **Kuota Geoapify habis** → permintaan gagal dan section hilang; cache 7 hari membatasi panggilan. Tidak ada fallback ke data statis.
- **Radius 1 km tidak menemukan apa pun di area sepi** → section kosong. Diterima; menaikkan radius mengubah makna "sekitar" dan tidak dilakukan otomatis.
- **Exact match `kota` peka huruf dan ejaan** → hasil kosong bila `kosts.city` tidak konsisten. Mitigasi: tautan kota selalu memakai nilai dari data kost, dan chip memperlihatkan nilai yang sedang dipakai.
- **Data demo hanya punya dua foto per kost** → galeri tidak penuh saat uji manual. Mitigasi: uji dengan data tambahan di test, bukan mengubah seeder pada perubahan ini.
- **Scoped binding bergantung pada nama relasi `roomTypes`** → mengganti nama relasi memutus route. Mitigasi: pemeriksaan kepemilikan eksplisit di controller tetap ada.
- **`Kost::photos()` mengembalikan foto tipe kamar lain** → galeri bisa bocor bila lupa `whereNull`. Mitigasi: pengumpulan foto terpusat di satu tempat dan ditutup test.
- **Cache basi setelah pemilik mengganti foto atau koordinat** → galeri memakai data langsung (tanpa cache), hanya lokasi sekitar yang di-cache dan kuncinya memuat koordinat.

## Migration Plan

Tidak ada migrasi basis data. Langkah rilis:

1. Pastikan `GEOAPIFY_API_KEY` terisi di lingkungan yang menampilkan section lokasi sekitar.
2. Generate ulang Wayfinder (`php artisan wayfinder:generate`).
3. Deploy; cache lama tidak perlu dibersihkan karena kunci cache baru.
4. Rollback: hapus route dan halaman; tidak ada data yang perlu dikembalikan. Cache `nearby:*` boleh dibiarkan sampai kedaluwarsa.

## Open Questions

- Kategori whitelist lokasi sekitar bisa disesuaikan setelah melihat data Geoapify untuk kota nyata. Daftar awal sudah cukup untuk membangun dan menguji; mengubahnya tidak mengubah spec maupun struktur tugas.