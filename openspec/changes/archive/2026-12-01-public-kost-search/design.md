# Design

## Context

Landing sudah punya query publik yang benar (`LandingController`) beserta agregat `min_price`/`available_rooms` lewat subquery berkorelasi, dan `kosts` punya indeks `(latitude, longitude)` serta check constraint rentang koordinat. Basis data hanya PostgreSQL (dev lewat lerd, tes memakai `aygkos_testing`), jadi fungsi trigonometri SQL PostgreSQL boleh dipakai langsung tanpa lapisan portabilitas.

Komponen peta sudah jadi: `resources/js/components/map/leaflet-map.tsx` memuat Leaflet secara dinamis, menggambar marker beserta popup dari `markers: {id, latitude, longitude, label}[]`, menggambar lingkaran radius ketika `radiusKm` diberikan, dan hanya menerima `onPick` pada mode pemilihan titik. `location-autocomplete.tsx` sudah menangani debounce, pembatalan permintaan, dan kuras kuota. Keduanya dipakai ulang tanpa ditulis ulang.

Belum ada rute, halaman, atau Form Request pencarian. Wayfinder menghasilkan helper dari rute, jadi rute harus ada sebelum helper frontend dibuat.

## Goals / Non-Goals

**Goals:**

- Satu query dasar yang dipakai bersama oleh daftar berkartu dan peta, sehingga kedua tampilan tidak pernah menampilkan himpunan yang berbeda.
- Biaya query tetap terkendali: satu query halaman + satu query jumlah, satu query marker, tanpa N+1.
- Filter sebagai satu sumber kebenaran di query string, dibaca server.

**Non-Goals:**

- Pencarian teks bebas atas nama kost atau alamat. FR hanya meminta pencarian lokasi, filter, dan urutan.
- Cache hasil pencarian. Volume data demo kecil; cache menambah invalidasi yang tidak diminta.
- PostGIS, tabel spasial, atau kolom turunan jarak.

## Decisions

### Daftar dan peta berbagi satu query dasar

Satu private method pada kontroler pencarian membangun query dasar (visibilitas publik, radius, filter) lalu mengembalikan dua turunannya: `paginate(12)` untuk kartu dan `limit(200)->get()` untuk marker dari klon query yang kolomnya dipangkas. Tidak ada Action terpisah: hanya satu pemanggil, dan `LandingController` sudah memakai pola query langsung di kontroler untuk baca-saja.

Alternatif yang ditolak: dua query terpisah yang masing-masing menyusun filter sendiri. Filter yang sama akan terduplikasi dan berisiko menyimpang antara peta dan daftar.

### Radius: bounding box lalu Haversine

Radius terpilih (1, 2, 3, 5, atau 10 km; bawaan 1 km) dihitung dua tahap:

1. Bounding box kasar pada `latitude`/`longitude` memakai selisih derajat (1 derajat lintang = radius bumi × π / 180 ≈ 111,19 km, memakai radius yang sama dengan Haversine; bujur dibagi `cos(lintang)`), sehingga indeks `(latitude, longitude)` masih terpakai.
2. Haversine SQL sebagai syarat akhir `jarak <= radius` dan sekaligus ekspresi pengurutan `terdekat`.

Bounding box hanya menyaring kandidat, bukan hasil akhir; Haversine tetap penentu. Tanpa bounding box, Haversine pada seluruh baris memaksa pemindaian penuh tabel.

Alternatif yang ditolak: PostGIS (`ST_DWithin`). Menambah ekstensi dan migrasi untuk kebutuhan yang sudah tercakup ekspresi SQL, padahal basis data hanya PostgreSQL satu mesin.

Alternatif yang ditolak: menghitung jarak di PHP setelah mengambil semua baris. Menghancurkan pagination dan tidak bisa diurutkan sebelum dipotong.

### Filter harga memakai ekspresi agregat yang sama dengan `harga mulai`

Subquery `min(price_per_month)` tipe aktif dipakai tiga kali dari satu closure: sebagai kolom `min_price` untuk kartu, sebagai syarat `where`, dan sebagai kunci urutan termurah/termahal. Satu definisi berarti angka yang tampil dan angka yang disaring tidak mungkin berbeda.

Alternatif yang ditolak: menyaring dengan `whereHas('roomTypes', harga dalam rentang)` seperti perilaku lama. Itu meloloskan kost yang punya tipe murah di luar rentang lalu menampilkan "harga mulai" di luar rentang yang dipilih pengguna. Delta spec `domain/kost-catalog` mengubah aturan ini.

Alternatif yang ditolak: menyaring alias `min_price` lewat `having`. PostgreSQL tidak menerima alias kolom SELECT di `WHERE`; memakai `HAVING` tanpa `GROUP BY` sah tetapi membingungkan pembaca.

### Empat grup filter, AND di dalam grup

- Fasilitas umum dan aturan kost: satu `whereHas` per ID terpilih pada relasi tingkat kost.
- Fasilitas kamar dan aturan kamar: satu `whereHas('roomTypes', aktif)` per ID terpilih, masing-masing berisi `whereHas(facilities|rules, ID)` untuk pilihan itu.

Setiap pilihan menjadi klausa tersendiri, sehingga semuanya wajib terpenuhi (AND). Pilihan tingkat kamar tidak diwajibkan berada pada tipe kamar yang sama: setiap pilihan mendapat `roomTypes` aktif tersendiri, jadi kamar dengan kamar mandi dalam dan kamar lain dengan AC tetap memenuhi dua centang tersebut.

Grup yang kosong tidak menghasilkan klausa. Empat grup dikirim terpisah, bukan satu larik gabungan, karena `scope` master berbeda dan UI harus memisahkannya.

### Visibilitas publik memakai satu scope di model `Kost`

Syarat `status = disetujui`, `deleted_at IS NULL` (sudah lewat `SoftDeletes`), owner `is_active`, dan punya tipe kamar aktif dengan `available_rooms > 0` dipindah ke scope `Kost::scopeTampilPublik()`. Landing memakai aturan yang sedikit berbeda (tidak mensyaratkan kamar tersedia), jadi landing tidak dialihkan ke scope ini; scope ini milik pencarian. Bila pola ini dipakai lagi, scope yang sama yang dipakai, bukan salinan.

### Peta memakai ulang `leaflet-map.tsx` dengan satu penambahan

Komponen ditambah prop opsional `onMarkerClick?: (id: string | number) => void`, dipasang lewat `marker.on('click', ...)`. Pemanggil pencarian memakainya untuk menampilkan ringkasan kost (nama, harga mulai, tautan detail) di panel samping peta; popup label tetap ada sebagai jalur cadangan tanpa JavaScript.

Alternatif yang ditolak: menulis komponen `SearchMap` baru. Duplikasi pemuatan dinamis Leaflet, layer, dan lingkaran radius hanya untuk satu callback.

Ringkasan marker memakai data yang sudah ada di payload marker, bukan permintaan tambahan per klik.

### Halaman detail tautan memakai rute detail yang belum ada

Kartu dan ringkasan marker menautkan ke detail kost (FR-SRC-08). Karena rute detail dibangun pada change terpisah, tautan dibuat lewat nama rute (`kosts.show`) yang baru dibuat pada change itu. Selama change ini, tautan memakai nama rute yang sama dan tugas perubahan nama rute tercatat di tasks; bila rute detail belum ada saat change ini diterapkan, tautan diarahkan ke `home` sementara dengan komentar `ponytail:` yang menyebut nama rute akhir. Ini satu-satunya kompromi yang diambil demi menjaga change tetap berjalan sendiri.

### Filter bertahan di query string

Form filter mengirim `router.get('/kosts', params, { preserveState: true, preserveScroll: true })`. Pagination memakai `withQueryString()` di server. Tidak ada state filter di komponen selain nilai awal yang dibaca dari props; menghindari dua sumber kebenaran antara UI dan URL.

Parameter divalidasi lewat `SearchRequest`; nilai tidak valid menghasilkan 422 (validasi Inertia), bukan diam-diam diabaikan. `lat`/`lng` wajib berpasangan. `urut=terdekat` tanpa lokasi diturunkan ke `terbaru` (bukan error), karena itu pilihan UI yang bisa muncul dari tautan lama.

### Halaman pencarian memakai kerangka publik sendiri

`app.tsx` memetakan setiap halaman selain `landing`, `auth/*`, dan `settings/*` ke `AppLayout` (sidebar). Halaman pencarian publik tidak boleh memakai sidebar itu, jadi nama halaman `search` ditambahkan ke cabang `null` bersama `landing`, dan halaman merender `LandingNavbar` serta footer-nya sendiri. `LandingNavbar` dipanggil dengan `showRecommendations={false}` karena anchor `#rekomendasi` tidak ada di halaman ini.

Alternatif yang ditolak: membuat `PublicLayout` baru. Satu halaman belum membenarkan lapisan tambahan; pola `landing` sudah memadai sebagai contoh.

### Navbar landing menautkan pencarian lewat rute, bukan anchor

Tautan `Cari Kost` pada `landing-nav-links.tsx` saat ini berupa anchor `#cari-kost` yang menunjuk panel hero. Karena panel hero pindah tujuan ke `/kosts`, anchor itu tidak lagi punya sasaran yang bermakna; tautan diubah menjadi `Link` Inertia ke rute pencarian. `LandingNavLink` diberi bentuk tambahan yang menerima `href` non-anchor, atau tautan pencarian dirender terpisah di navbar.

## Risks / Trade-offs

- **Radius dan urutan terdekat memakai ekspresi Haversine, tidak bisa diindeks** → bounding box menahan kandidat lebih dulu; tanpa indeks spasial ini batas wajar untuk satu mesin PostgreSQL dan volume katalog.
- **Bounding box memakai pendekatan datar (derajat) sehingga sedikit melebar di dekat kutub** → tidak relevan untuk Indonesia; Haversine tetap menjadi syarat akhir sehingga tidak ada hasil di luar radius.
- **Batas 200 marker bisa menyembunyikan hasil** → pengguna diberi keterangan jumlah titik dibatasi, dan daftar berkartu tetap lengkap lewat pagination.
- **Percent-encoded fasilitas dan aturan membuat URL panjang pada banyak centang** → dapat diterima; parameter yang tidak ada di master ditolak validasi sehingga tautan rusak tidak menghasilkan hasil aneh.
- **Tautan detail bergantung pada rute change lain** → komentar `ponytail:` menandai titik ganti; bila change detail digabung lebih dulu, tautan langsung benar.

## Migration Plan

Tidak ada perubahan skema. Deploy hanya menambah rute dan halaman. Rollback: hapus rute `/kosts`, kembalikan panel hero ke keadaan nonaktif, hapus halaman dan komponennya. Tidak ada data yang perlu dipulihkan.

## Open Questions

None.