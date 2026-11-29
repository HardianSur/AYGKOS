# Design

## Context

Lihat `proposal.md` untuk motivasi. Keadaan yang membentuk rancangan ini:

- `rooms` sudah dihapus (`2026_11_24_000001_drop_rooms_table.php`). "1500 kamar" hanya bisa berarti 1500 baris `room_types`; jumlah kamar fisik hidup di kolom `total_rooms`/`available_rooms`.
- `photos` dijaga CHECK untuk pasangan `category` ↔ `room_type_id` dan dua indeks unik parsial untuk satu foto utama per kost dan per tipe kamar. Seeder tidak bisa asal menempel `is_primary = true`.
- `kost_documents` unik pada `(kost_id, type)`, bukan pada `file_path`, sehingga satu berkas fisik boleh dirujuk ribuan baris.
- `storage/app/public` dan `storage/app/private` mengabaikan seluruh isinya lewat `.gitignore` (`*` + `!.gitignore`). Berkas yang hanya hidup di storage tidak ikut repositori.
- `KostPolicy::create` menuntut `is_active`, peran `pemilik_kost`, dan `hasVerifiedIdentity()`; `SubmitKost` menulis dokumen ke disk `local` dan foto ke disk `public` lewat `App\Actions\StoreImage` (WebP).
- `phpstan.neon` menganalisis `database/` pada level 7.
- `tests/Pest.php` menyemai `RoleSeeder` di setiap tes; seeder demo tidak boleh ikut jalan di sana.

## Goals / Non-Goals

**Goals:**

- Satu berkas seeder yang bisa dijalankan pada basis data yang sudah dimigrasi, aman diulang, dan selesai dalam hitungan detik-menit, bukan jam.
- Setiap baris yang ditulis sah menurut seluruh CHECK dan indeks unik di basis data, bukan sah karena kebetulan.
- Berkas aset ikut repositori sehingga clone bersih tetap menghasilkan data demo yang lengkap.

**Non-Goals:**

- Tidak mengubah skema, tidak menambah migrasi, tidak menambah dependensi.
- Tidak membuat antarmuka atau alur pengelolaan tipe kamar; itu milik change `owner-manage-room-types`.
- Tidak menyentuh `DatabaseSeeder`, `composer setup`, `phpunit.xml`, atau CI.
- Tidak menjanjikan foto yang benar-benar cocok dengan kostnya; foto dipakai ulang lintas kota sesuai permintaan satu berkas fisik per aset.

## Decisions

### Aset biner di `database/seeders/assets/`, disalin ke storage saat seeder jalan

Dua belas foto sumber dikonversi sekali dengan `magick -resize 1200x -quality 80` ke WebP dan di-commit bersama `seederdoc.pdf` (982 KB). Seeder menyalinnya ke `storage/app/public/kosts/demo/<nama>.webp` dan `storage/app/private/kost-documents/seederdoc.pdf` dengan penjaga `Storage::exists()`, lalu seluruh baris menunjuk path hasil salinan.

- Alternatif ditolak: hanya menunjuk storage lokal — clone bersih menghasilkan 700 kartu tanpa gambar dan antrean verifikasi Admin tanpa dokumen.
- Alternatif ditolak: membuat PDF minimal di runtime — dokumen tidak lagi berkas yang diberikan pengguna.

Konsekuensi: ~800 KB WebP + 982 KB PDF di repositori. Dapat diterima untuk perkakas pengembangan.

### Penulisan lewat query builder, bukan `Model::create()` per baris

Relasi dirangkai di memori: `Str::uuid7()` dibangkitkan sendiri untuk `users`, `kosts`, `room_types`, `photos`, lalu `DB::table()->insert()` per 500 baris. Satu transaksi membungkus seluruh proses. Dengan cara ini 700 kost × (1 foto + 5 dokumen + 7 pivot fasilitas + 4 pivot aturan) ≈ 12.000 baris selesai tanpa 12.000 round-trip Eloquent dan tanpa melatih ulang event model.

`UserFactory` tetap dipakai 500 kali karena `Hash::make` sudah di-cache statis oleh factory; menulis hash sendiri hanya menambah risiko.

- Alternatif ditolak: `Kost::create()` per baris — sederhana tetapi 10-50× lebih lambat dan memicu observer/event yang tidak relevan untuk data demo.

### Penanda demo berupa domain surel, bukan kolom baru

Semua akun demo memakai domain `@demo.aygkos.test`. Pembersihan sebelum pengisian menghapus pengguna beralamat domain itu; kost, tipe kamar, foto, dokumen, dan pivot ikut terhapus lewat `cascadeOnDelete`/`restrictOnDelete` yang sudah ada. Data non-demo tidak pernah cocok dengan filter ini.

Sebagian kecil akun demo nonaktif dan sebagian kost terhapus lunak, jadi pembersihan memakai `forceDelete()` pada kost demo agar baris terhapus lunak tidak tertinggal dan `(kost_id, name)` pada `room_types` tidak bentrok pada pemanggilan berikutnya. Alternatif tanpa kolom penanda dipilih karena tidak mengubah skema.

Berkas aset sengaja tidak dihapus saat pembersihan: disalin ulang dengan penjaga `exists()`, isi storage tetap satu berkas per aset.

### Koordinat dari titik jangkar kecamatan nyata, bukan satu pusat kota

Setiap kota mendapat 3-4 titik jangkar hasil geocode (kecamatan/landmark nyata), lalu tiap kost digeser ±150-350 m dari jangkar terdekat secara deterministik (tanpa `rand()` global; indeks baris menentukan offset). Jangkar terverifikasi:

| Kota | Jangkar (lat, lon) |
|---|---|
| Bandung | Dago `-6.875007, 107.615952`; Setiabudi `-6.864313, 107.594223`; Cihampelas `-6.884212, 107.604709`; Buah Batu `-6.943650, 107.628787` |
| Jakarta | Kemang `-6.261110, 106.815326`; Tebet `-6.226397, 106.858438`; Kelapa Gading `-6.159937, 106.902482`; Cilandak `-6.289798, 106.796926` |
| Surabaya | Gubeng `-7.279294, 112.756664`; Rungkut `-7.319732, 112.790536`; Wonokromo `-7.302055, 112.739222`; Tandes `-7.255147, 112.674021` |
| Yogyakarta | Depok `-7.758121, 110.393756`; Seturan `-7.769048, 110.410001`; Kotabaru `-7.785886, 110.374231`; Sinduadi `-7.758232, 110.372737` |
| Bekasi | Harapan Indah `-6.187833, 106.975818`; Jatiasih `-6.305498, 106.952339`; Pondok Gede `-6.283935, 106.911826`; Jatiwaringin `-6.272486, 106.927393` |
| Semarang | Tembalang `-7.060145, 110.446601`; Banyumanik `-7.060668, 110.418927`; Pedurungan `-7.001188, 110.476062`; Ngaliyan `-6.998115, 110.350615` |
| Medan | Padang Bulan `3.555442, 98.661253`; Setiabudi `3.558416, 98.644249`; Helvetia `3.613437, 98.645413`; Sunggal `3.579030, 98.621681` |
| Denpasar | Renon `-8.686059, 115.239216`; Teuku Umar `-8.669175, 115.214998`; Ubung `-8.632744, 115.200533`; Sesetan `-8.702958, 115.220376` |
| Jatinangor | Jatinangor `-6.934272, 107.772307`; Cileunyi `-6.941193, 107.743456`; Sayang `-6.933531, 107.773330`; Cibeusi `-6.932299, 107.766421` |

Alamat diturunkan dari nama jangkar (`Jalan ...`, kelurahan, kecamatan), jadi alamat dan koordinat tidak saling bertentangan.

### Klaster Satu University: 11 jalan hasil reverse-geocode

Pusat kampus `-6.93829, 107.61635` (dua titik pengguna adalah bounding box kampus, jarak 34 m; alamat `Satu University, 63 Jalan BKR, Ancol, Regol, Kota Bandung 40253`). Sebelas titik sudah diuji reverse-geocode dan semuanya jatuh pada jalan permukiman nyata sejauh 276-560 m dari pusat:

```
1  -6.9372120 107.6129112  Jalan Sritunggal, Cigereleng
2  -6.9361341 107.6179789  Pasirluyu
3  -6.9397273 107.6201507  Pasirluyu
4  -6.9417934 107.6152641  Jalan Srimolek, Ancol
5  -6.9406256 107.6116443  Jalan Kembar Baru Selatan I, Cigereleng
6  -6.9377510 107.6187028  Jalan BKR, Pasirluyu
7  -6.9429612 107.6171644  Jalan Pasir Salam III, Ancol
8  -6.9345171 107.6136352  Jalan Mochammad Iwan, Ancol
9  -6.9348764 107.6210557  Jalan Buah Batu, Cijagra
10 -6.9334391 107.6158070  Jalan Ancol Timur III, Ancol
11 -6.9412544 107.6194268  Pasirluyu
```

Kesebelasnya bagian dari 180 kost Bandung dan berstatus `disetujui`.

### Distribusi

```
500 pemilik_kost   300 owner -> 1 kost, 200 owner -> 2 kost
700 kost           180 Bandung | 150 Jakarta | 90 Surabaya | 80 Yogyakarta
                    60 Bekasi | 50 Semarang | 40 Medan | 30 Denpasar | 20 Jatinangor
1500 tipe kamar    600 kost -> 2 tipe, 100 kost -> 3 tipe (11 klaster + 89 lain)

status kost       disetujui 620 | menunggu_verifikasi 40 | nonaktif 20
                  ditolak 12 (+status_reason) | ditangguhkan 8 (+status_reason)
                  terhapus lunak 5
owner nonaktif    8 (kostnya disetujui, tetap tersaring dari daftar publik)
tipe nonaktif     120
```

Tipe kamar memakai nama bervariasi (`Kamar Standar`, `Kamar AC`, `Kamar Mandi Dalam`, `Kamar Premium`) agar unik `(kost_id, name)` tidak pernah bentrok.

### Data demo berupa kelas PHP bertipe, bukan JSON

Data statis (jangkar kota, 11 titik klaster, nama kost template, angka distribusi) disimpan sebagai kelas PHP dengan docblock array-shape, bukan berkas `.json`.

- `json_decode()` menghasilkan `mixed`, sehingga lolos phpstan level 7 menuntut validasi bentuk manual yang tidak berguna bagi pembaca. Kelas PHP dengan signature dan docblock `array{lat: float, lon: float, ...}` dianalisis penuh tanpa kode tambahan.
- JSON tidak bisa komentar. Data ini butuh catatan asal-usul ("titik ini hasil reverse-geocode OSM", "11 titik = klaster Satu University") supaya anggota lain tahu mana yang boleh diubah.
- Berkas biner (`.webp`, `.pdf`) tetap berkas; hanya data teks yang menjadi PHP.

Yang di-hardcode hanya data sumber, bukan 700 baris kost. Tujuh ratus kost, 1500 tipe kamar, dan seluruh pivot dihasilkan dari angka distribusi + indeks baris deterministik, sehingga berkasnya tetap ±150 baris dan dapat ditinjau sekali duduk. JSON dengan 700 entri akan menjadi ribuan baris yang tidak ada yang mau review.

### Berkas seeder dipecah tiga kelas

- `database/seeders/DemoDataSeeder.php` — orkestrasi: `purge()`, `copyAssets()`, satu `DB::transaction()`, lalu penyusunan baris (owner → kost → foto/dokumen/pivot → tipe kamar).
- `database/seeders/DemoData/CityAnchors.php` — `final class` dengan `all()`, `cluster()`; jangkar 9 kota dan 11 titik klaster, bertipe penuh.
- `database/seeders/DemoData/KostTemplate.php` — nama kost, nama jalan per jangkar, deskripsi, dan angka distribusi.

Pemisahan ini menjaga berkas seeder di bawah batas keterbacaan dan membuat koordinat dapat dikoreksi tanpa menyentuh logika penulisan.

## Risks / Trade-offs

**[Berkas aset membuat repositori bertambah ~1,8 MB]** → Diterima; hanya masuk sekali dan menggantikan kebutuhan menyimpan `docs/AYGKOS Kost Landing Page/` setelah change `public-landing-page` menghapusnya.

**[Seeder dijalankan pada basis data yang sudah berisi 700 kost demo dari versi seeder sebelumnya]** → Pembersihan berbasis domain surel dan `forceDelete()` membuat hasil akhir selalu sama, tetapi baris demo lama yang domainnya berbeda akan tertinggal. Risiko rendah karena domain demo hanya dipakai seeder ini.

**[Pembersihan menghapus akun demo beserta kost yang sudah diberi tanggapan/verifikasi manual saat uji coba]** → Diterima dan didokumentasikan: seeder demo bersifat merusak untuk data demo, bukan untuk data non-demo. Tidak ada data non-demo yang memakai `@demo.aygkos.test`.

**[Foto dipakai ulang lintas kota sehingga gambar Bandung muncul di Medan]** → Diterima sesuai permintaan satu berkas fisik per aset; keanekaragaman visual bukan tujuan seeder ini.

**[Jangkar diambil dari geocode saat ini; jalan bisa berubah nama]** → Jangkar disimpan sebagai konstanta di repositori, bukan diambil ulang saat seeder jalan, sehingga hasil deterministik dan dapat ditinjau tanpa bergantung jaringan.

## Migration Plan

Tidak ada migrasi skema. Urutan pakai:

1. `php artisan migrate --seed` (master data + akun demo bawaan).
2. `php artisan db:seed --class=DemoDataSeeder`.
3. Untuk kembali ke keadaan tanpa data demo: `php artisan migrate:fresh` lalu ulangi langkah 1.

Rollback = hapus akun berdomain `@demo.aygkos.test` beserta turunannya (persis yang dilakukan pembersihan seeder).

## Open Questions

Tidak ada. Jumlah kota, jangkar, distribusi status, dan klaster sudah tetap; perubahan berikutnya hanya nilai konstanta.