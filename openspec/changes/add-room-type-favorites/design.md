# Design

## Context

- `RoomType` dan `Kost` memakai `SoftDeletes`; `Kost` memiliki `scopeTampilPublik()` yang mensyaratkan ada tipe kamar `aktif` dengan `available_rooms > 0`. Scope itu dipakai pencarian, bukan detail, sehingga tidak boleh dipakai ulang untuk favorit.
- Halaman detail kost (M3.2) belum ada. Backend favorit dan halaman daftar bisa dibangun lebih dulu, tetapi titik masuk penanda favorit baru ada setelah M3.2.
- Layer proyek: Controller → FormRequest → Policy → Action → Model. Otorisasi memakai `Gate::authorize` dan Policy. Frontend Inertia v3 + Wayfinder; route helper tidak ditulis manual.
- Lihat `proposal.md` untuk motivasi dan `specs/customer/favorites/spec.md` untuk perilaku yang harus dipenuhi.

## Goals / Non-Goals

**Goals:**

- Favorit yang tetap akurat saat status tipe kamar, status kost, atau status pemilik berubah.
- Satu definisi status ketersediaan yang dipakai daftar favorit dan penanda di detail.
- Endpoint idempoten dan aman terhadap klik ganda.
- Tanpa tabel snapshot dan tanpa denormalisasi harga/nama.

**Non-Goals:**

- Notifikasi saat kamar tersedia lagi.
- Favorit tingkat kost.
- Pencarian, pengurutan khusus, atau pengelompokan favorit.
- Sinkronisasi favorit sebelum login.

## Decisions

**1. Favorit menunjuk `room_types`, bukan `kosts`.**
Ketersediaan dan harga melekat pada tipe kamar. Pada favorit tingkat kost, kost yang semua kamarnya habis keluar dari `scopeTampilPublik()` dan favorit tampak hilang tanpa penjelasan. Alternatif kost-level ditolak karena kehilangan granularitas dan memperburuk kasus kamar habis.

**2. Baris favorit tanpa `deleted_at` dan tanpa `updated_at`.**
Unfavorite menghapus baris; refavorite membuat baris baru. Alternatif soft delete ditolak: status favorit biner, dan soft delete memaksa unique index parsial yang tidak memberi manfaat. `created_at` saja mengikuti pola `notifications`; model memakai `const UPDATED_AT = null`.

**3. Status dihitung saat baca, tidak disimpan.**
Tiga status adalah fungsi dari `room_types`, `kosts`, dan `users`. Menyimpan salinan status berarti harus menjaga sinkronisasi dari empat jalur perubahan (owner, admin, penjadwal, seeder). Alternatif kolom `status` pada favorit ditolak.

**4. Scope baru untuk "tampil di detail", terpisah dari `scopeTampilPublik()`.**
`RoomType::scopeTampilDetail()` (nama dapat disesuaikan) mensyaratkan tipe `aktif`, kost `disetujui`, pemilik aktif, dan keduanya tidak trashed — **tanpa** syarat `available_rooms`. Scope ini dipakai untuk memvalidasi POST favorit. Memakai `scopeTampilPublik()` ditolak karena tipe `penuh` justru boleh difavoritkan.

**5. Baca daftar dengan `withTrashed()` pada relasi.**
`Favorite::roomType()` dan `roomType.kost` dimuat dengan `withTrashed()` agar item `tidak tersedia` tetap punya data. Tanpa itu, relasi bernilai `null` dan halaman gagal render. Status dihitung di PHP dari relasi yang sudah dimuat, bukan subquery `CASE`; volume per Customer kecil dan logika tiga tabel lebih terbaca di PHP.

**6. Hapus favorit lewat id favorit.**
`DELETE /favorites/{favorite}` dengan Policy kepemilikan. Alternatif `DELETE /favorites/{roomType}` ditolak: implicit route binding membuang `RoomType` yang soft-deleted, sehingga user tidak bisa menghapus item yang justru berstatus `tidak tersedia`.

**7. Tambah favorit idempoten dengan unique index.**
`POST /favorites/{roomType}` memakai `firstOrCreate`. Unique `(user_id, room_type_id)` adalah penjaga akhir untuk dua tab bersamaan; pelanggaran unique ditangani dengan membaca ulang baris yang sudah ada, bukan dengan error 500.

**8. Guest memakai alur login biasa.**
Route favorit berada di grup `auth`, `verified`, `role:customer`. Guest yang menekan favorit di halaman detail diarahkan ke login dengan intended URL detail kost; setelah login tidak ada favorit yang otomatis tersimpan. Pada kartu landing dan pencarian, guest melihat dialog login di tempat agar tetap berada di daftar kost. Alternatif menyimpan niat di session/localStorage ditolak karena menambah state lintas login tanpa manfaat yang jelas.

**9. Satu daftar, status sebagai penanda.**
Item `tersedia`, `penuh`, dan `tidak tersedia` tampil dalam satu daftar terbaru-dulu, tanpa tab filter. Paginasi menghitung semua item. Alternatif tab "tersedia/tidak tersedia" ditolak; ia menggandakan query dan menyembunyikan item yang justru perlu dihapus user.

**10. Detail payload menyertakan penanda favorit sekali per kost.**
Saat halaman detail dibangun, seluruh `room_type_id` yang difavoritkan user diambil dengan satu query `pluck`, bukan satu `exists` per kartu. Kartu landing dan pencarian memakai pola yang sama, tetapi aksinya menyimpan tipe kamar aktif termurah karena favorit menunjuk `room_types`; harga "mulai" pada kartu berasal dari tipe yang sama sehingga ikon dan angka yang tampil konsisten.

**11. Notifikasi ketersediaan tidak dibangun di sini.**
Menunggu change terpisah karena membutuhkan hook perubahan `available_rooms`, preferensi, dan dedupe notifikasi.

## Risks / Trade-offs

- **Relasi soft-deleted menjadi `null`** → selalu muat `roomType` dan `kost` dengan `withTrashed()`; uji daftar dengan tipe dan kost terhapus.
- **N+1 pada daftar favorit** → eager load `roomType`, `kost`, `photos` dalam satu query bertingkat; uji jumlah query.
- **Balapan dua tab menambah favorit** → unique index + `firstOrCreate` dengan fallback baca ulang; uji simpan ganda.
- **`penuh` berubah menjadi `tidak tersedia` saat kost ikut kehilangan semua kamar** → status dihitung ulang setiap baca, bukan disimpan; perilaku ini diterima dan tidak perlu data migration.
- **Favorit menumpuk untuk tipe yang sudah lama tidak aktif** → tidak ada auto-purge; user dapat menghapus sendiri. Menambah pembersihan otomatis akan menyalahi aturan "favorit bertahan".
- **Tipe kamar dihapus lalu dibuat ulang dengan nama sama** → favorit lama tetap menunjuk tipe lama yang berstatus `tidak tersedia`; user harus memfavoritkan tipe baru. Alternatif mencocokkan berdasarkan nama ditolak karena nama dapat berubah.
- **Ketergantungan M3.2** → penanda favorit di halaman detail ditunda sampai detail kost ada; backend dan halaman daftar tetap dapat dirilis lebih dulu.

## Migration Plan

1. Migration `favorites` + model + relasi.
2. Scope `tampilDetail` pada `RoomType`, Policy `FavoritePolicy`, Action tambah/hapus, controller dan route Customer.
3. Halaman `customer/favorites/index` + prop `is_favorited` yang disiapkan untuk detail.
4. Tes fitur untuk status, soft delete, otorisasi, dan idempotensi.
5. Dokumen: FR V004, ERD V009, roadmap M3.3.

Rollback: hapus route dan halaman, lalu drop tabel `favorites`. Tidak ada data lain yang bergantung pada tabel ini.
