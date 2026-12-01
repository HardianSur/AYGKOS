# Proposal

## Why

Landing page publik sudah live, tetapi panel pencariannya sengaja dinonaktifkan dan tidak ada rute pencarian sama sekali. Akibatnya FR-SRC-01 s.d. FR-SRC-07 belum terpenuhi: pengunjung tidak dapat menemukan kost berdasarkan lokasi, harga, tipe, fasilitas, dan aturan. Primitif yang dibutuhkan sudah ada (komponen peta Leaflet dengan marker dan lingkaran radius, autocomplete Geoapify, indeks `(latitude, longitude)`, agregat harga mulai di landing), jadi yang kurang adalah halaman pencarian yang menyambungkannya.

## What Changes

- Rute publik `GET /kosts` yang menampilkan daftar hasil dan peta, dapat dibuka tanpa login.
- Lokasi dicari lewat autocomplete Geoapify, dikonversi ke koordinat, lalu hasil dibatasi radius maksimum pilihan (1/2/3/5/10 km, bawaan 1 km) memakai bounding box pada indeks `(latitude, longitude)` dilanjutkan Haversine di SQL, tanpa PostGIS.
- Filter: rentang harga bulanan, tipe kost (putra/putri/campur), ketersediaan tipe kamar aktif dengan `available_rooms` lebih dari nol, fasilitas umum, fasilitas kamar, aturan kost, dan aturan kamar sebagai empat grup terpisah dengan semantik AND di dalam grup.
- Rentang harga dihitung terhadap harga mulai kost (harga tipe kamar aktif termurah), sehingga angka "harga mulai" pada kartu selalu berada di dalam rentang yang dipilih.
- Urutan: terdekat (hanya bila lokasi dipilih), termurah, termahal, terbaru. Tanpa pilihan pengguna, urutan default terbaru, atau terdekat bila lokasi dipilih.
- Hasil dipagination 12 kartu per halaman; peta menampilkan seluruh hasil filter dengan batas atas 200 marker, bukan hanya halaman aktif.
- Peta memakai komponen Leaflet yang sudah ada: marker hasil, lingkaran radius saat lokasi dipilih, dan ringkasan kost dengan tautan ke halaman detail ketika marker diklik.
- Filter tertahan di query string sehingga dapat dibagikan dan bertahan saat berpindah halaman.
- Panel pencarian pada hero landing diaktifkan: isian lokasi memakai autocomplete dan tombol mengirim ke `/kosts`.

Di luar cakupan change ini: halaman detail kost (FR-SRC-08), tombol Hubungi Pemilik dan Ajukan Sewa (FR-KTK), serta dropdown kota dari mockup yang tidak diminta FR-SRC-02.

## Capabilities

### New Capabilities

- `search/kost-search`: halaman pencarian publik `/kosts` — parameter pencarian, filter empat grup, urutan, pagination kartu hasil, dan batas marker peta.

### Modified Capabilities

- `domain/kost-catalog`: filter rentang harga pada hasil pencarian berubah dari "memiliki minimal satu tipe kamar aktif dengan harga dalam rentang" menjadi "harga mulai kost berada dalam rentang".
- `landing/home`: panel pencarian pada hero berubah dari nonaktif menjadi aktif dan mengarah ke `/kosts`.
- `platform/map-geocoding`: peta hasil pencarian menampilkan seluruh kost hasil filter dengan batas atas 200 marker, terpisah dari pagination daftar.

## Impact

- **Rute & kontroler**: `routes/web.php` bertambah rute publik `GET /kosts`; satu kontroler pencarian baru beserta Form Request-nya.
- **Model**: scope query `Kost` untuk pencarian (visibilitas publik, bounding box, Haversine, filter fasilitas/aturan, agregat harga mulai).
- **Frontend**: halaman baru `resources/js/pages/search.tsx`, komponen panel filter dan kartu hasil; `landing-search-panel.tsx` diaktifkan; `leaflet-map.tsx` dan `location-autocomplete.tsx` dipakai ulang.
- **Wayfinder**: helper rute `/kosts` hasil regenerate (`php artisan wayfinder:generate`).
- **Spesifikasi dokumen**: tidak mengubah `docs/ERD/erd.md` maupun `docs/FunctionalRequirment/functional_requirment.md`, jadi tidak ada versi dokumen baru dan tidak ada baris `release.md`.
- **Dependensi**: tidak ada paket baru; `leaflet` dan Geoapify sudah terpasang, `GEOAPIFY_API_KEY` sudah dikonfigurasi.
- **Tes**: tes fitur baru untuk visibilitas publik, radius, filter empat grup, urutan, pagination, batas marker, dan validasi parameter.