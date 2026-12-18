# Design

## Context

Lihat `proposal.md` — Why. Keadaan kode saat ini yang membentuk keputusan:

- `Admin\ComplaintController@index` sudah menerima `status`/`category` lewat `filterValue()` dan meneruskannya ke halaman Inertia. `Admin\UserController` sudah memakai pola `q`.
- `Owner\RoomTypeController@update` memakai `UpdateRoomType` yang mengganti seluruh data tipe kamar (pasangan fasilitas, peraturan, spesifikasi, foto), sehingga tidak cocok untuk ubah cepat. `GuardsRoomTypeFreeze` dipakai aksi tulis tipe kamar untuk menolak perubahan saat `deletion_requested_at` terisi dan melakukan `lockForUpdate()` pada kost.
- `FavoriteButton` punya dua perilaku: bila `loginRedirect` diisi ia langsung `router.visit(login)`; tanpa itu ia membuka dialog login. `kosts/show.tsx` memberi `loginRedirect` untuk tombol favorit dan memakai `reportHref` langsung ke login untuk Guest; `WhatsAppButton` sudah memakai dialog login sebagai pola acuan.
- Sidebar digambar `app-sidebar.tsx` (satu `NavMain` berlabel "Platform", `NavFooter` Repository/Documentation) dan `app-header.tsx` punya `rightNavItems` Repository/Documentation yang duplikat.
- `app.blade.php` menautkan `/favicon.ico`, `/favicon.svg`, `/apple-touch-icon.png`; berkasnya masih ikon Laravel (`#FF2D20`). Logo rumah ada di `AppLogoIcon` dengan viewBox `0 0 40 42` dan path `M20 2L38 18H34V40H24V28H16V40H6V18H2L20 2Z`.
- Email memakai template markdown bawaan Laravel; header vendor hanya menampilkan logo Laravel ketika `$slot === 'Laravel'`, selain itu teks nama aplikasi. Belum ada view mail kustom yang dipublikasikan.

## Goals / Non-Goals

**Goals:**
- Perilaku baru dapat diuji di level HTTP (filter/search, aksi ubah cepat, penolakan freeze/otorisasi) dan level render/aset (dialog Guest, ikon, header email).
- Perubahan kecil, tanpa dependensi baru, mengikuti layer Controller -> FormRequest -> Policy -> Action -> Model.

**Non-Goals:**
- Tidak menambah pencarian ke halaman "Aduan Saya" atau antrean lain.
- Tidak mengubah aturan yang mengizinkan ubah seluruh data tipe kamar di formulir penuh.
- Tidak membuat komponen dialog login generik lintas aplikasi; cukup satu komponen kecil yang dipakai ulang di detail kost.
- Tidak mengganti aset pada dokumen landing statis `docs/AYGKOS-Kost-Landing-Page/`.

## Decisions

### Pencarian aduan: parameter `q` dengan `whereLike` tidak peka huruf

Controller menormalkan `q` (`trim`, kosong -> `null`), lalu membungkus kondisi pencarian dalam satu grup `where` agar tidak menimpa `AND` penyaring status/kategori: judul, deskripsi, nama pengadu, email pengadu, dan nama kost. Di PostgreSQL gunakan `whereLike($column, "%{$q}%", caseSensitive: false)` (menghasilkan `ILIKE`) dan escape `%`, `_`, `\` pada `q` agar sesuai pencarian teks literal. `whereHas` dipakai untuk relasi `user` dan `kost` agar tidak menambah join yang menduplikasi baris. Nilai `q` diteruskan ke halaman Inertia sebagai nilai awal isian; filter bar Admin yang ada jadi acuan bentuk UI.

Alternatif: full-text search Postgres (`to_tsvector`) ditolak karena berlebihan untuk data kecil dan tidak cocok untuk nama/email.

### Ubah cepat kamar tersedia: aksi parsial terpisah

Tambah aksi `PATCH /owner/kosts/{kost}/room-types/{roomType}/available-rooms` (route name `owner.room-types.available-rooms.update`) dengan FormRequest khusus yang memvalidasi `available_rooms` integer `min:0` dan `lte:total_rooms` pada baris tipe kamar terkait. Action `UpdateAvailableRooms` memakai otorisasi dan `GuardsRoomTypeFreeze` yang sama dengan aksi tulis tipe kamar, lalu mengisi hanya `available_rooms`. Alternatif memakai `update` penuh dengan field parsial ditolak karena `UpdateRoomType` menghapus relasi yang tidak dikirim; alternatif menumpangkan pada `changeStatus` ditolak karena mencampur dua aksi.

### Modal ubah cepat di daftar tipe kamar

Card list `owner/kosts/types/index.tsx` sudah memakai satu `Dialog` aksi dengan union `status|delete`; tambahkan varian `available` pada union yang sama, state nilai input, dan tombol pemicu yang dirender hanya bila `!isFrozen` (termasuk kartu dengan `available_rooms = 0`). Pengiriman via `router.patch` mengikuti `confirmAction` yang ada, lalu reset state dan tampilkan galat validasi di bawah field seperti formulir lain.

### Dialog login Guest dipakai ulang untuk favorit dan Laporkan

`FavoriteButton` diubah sehingga Guest selalu membuka dialog login; bila `loginRedirect` diberikan, tautan masuknya membawa parameter `redirect` ke halaman asal. `other-room-types.tsx` otomatis ikut karena meneruskan `loginRedirect`. Untuk **Laporkan**, `kosts/show.tsx` tidak lagi memakai tautan langsung ke login untuk Guest; ia membuka dialog login yang sama. Satu komponen kecil `LoginRequiredDialog` di `components/kost/` memuat pesan, tombol Batal, dan tautan Masuk dengan `redirect`, dipakai `FavoriteButton` dan `show.tsx`.

Alternatif: membiarkan redirect langsung. Ditolak karena permintaan pengguna adalah dialog yang menjelaskan aksi dan spec sudah mengaturnya.

### Sidebar: dua grup bernama untuk Admin, Dashboard tanpa label

`app-sidebar.tsx` membangun daftar grup: Dashboard tanpa label grup, lalu untuk `isAdmin` grup **Operasional** (Verifikasi Kost, Aduan) dan **Manajemen** (Pengguna, Fasilitas, Peraturan). `NavMain` sudah merender `SidebarGroupLabel` bila `label` ada; izinkan label kosong untuk Dashboard. Owner tetap dengan menu Dashboard, Kost Saya, dan Aduan Saya. `footerNavItems` dan `rightNavItems` tidak lagi memuat Repository/Documentation; hapus nilainya, biarkan komponen `NavFooter` tetap ada bila dipakai.

### Identitas visual: satu path logo, tiga format

`favicon.svg` memakai viewBox `0 0 40 42` dan path rumah dengan warna selaras `AppLogoIcon`. `favicon.ico` (32x32) dan `apple-touch-icon.png` (180x180) dibuat dari SVG yang sama dengan `rsvg-convert`/`convert` dan di-commit sebagai aset statis. Judul cadangan HTML: `config/app.php` `name` default `AYGKOS` dan `APP_NAME=AYGKOS` di `.env.example` sehingga `app.blade.php` tidak pernah jatuh ke "Laravel".

Email: salin template header bawaan Laravel ke `resources/views/vendor/mail/html/header.blade.php` lalu ganti agar selalu menampilkan gambar logo rumah AYGKOS dari berkas PNG publik `public/images/aygkos-logo.png` dengan `alt="AYGKOS"`. Alternatif SVG inline ditolak karena dukungan klien email terbatas. Test merender view header dan memastikan memuat `AYGKOS` serta tidak memuat logo Laravel.

## Risks / Trade-offs

- `%`/`_` pada `q` menjadi wildcard → escape sebelum `whereLike`.
- Ikon biner hasil generate sulit direview di diff → simpan sumber SVG dan verifikasi ukuran kecil sekilas.
- Gambar pada header email bisa diblokir klien → `alt="AYGKOS"` dan teks nama tetap tampil.
- Sidebar tidak punya tes JS → mitigasi dengan komponen grup sederhana dan gate `npm run types:check` + `npm run build`.
- Perubahan `FavoriteButton` memengaruhi kartu landing/`search-result-card` (tanpa `loginRedirect`) → perilaku Guest di sana tetap membuka dialog login tanpa redirect, sesuai spec `customer/favorites` yang ada.

## Migration Plan

Tidak ada migrasi basis data. Rollback cukup revert commit; aset ikon dan view mail kembali ke versi lama. Tidak ada perubahan format data atau konfigurasi wajib.
