# Release Catatan Perubahan Dokumen

Berkas ini mencatat setiap versi dokumen yang dipensiunkan ke `logs/`. Satu dokumen satu `release.md` (ERD terpisah dari Functional Requirement), karena penomoran versi berjalan per dokumen.

## Aturan

1. Satu versi = satu perubahan dokumen yang diterima. Bukan per commit.
2. Berkas di `logs/` bersifat beku (immutable). Salah isi diperbaiki pada versi berikutnya, tidak pernah menyunting atau menghapus berkas lama.
3. `V001` adalah versi awal. Tidak ada versi yang dipensiunkan sebelum `V002` dibuat.
4. Format tanggal: `dd-mm-yyyy:HH:MM WIB`, jam 24 jam, zona Asia/Jakarta.
5. Koreksi editorial (typo, format tabel, tautan) dicatat sebagai baris `editorial` tanpa menambah versi dan tanpa memensiunkan berkas.
6. Dokumen di `logs/` hanya berpindah tempat saat versi baru diterima. Waktu `Dibuat` = waktu git mencatat isi versi itu pertama kali masuk repositori.

## Riwayat

| Versi | Berkas | Dibuat | Dipensiunkan | Jenis | Ringkasan | Alasan | Rujukan |
|---|---|---|---|---|---|---|---|
| V001 | logs/V001-erd.md | 17-11-2026:17:45 WIB | 17-11-2026:23:43 WIB | minor | Baseline ERD: 11 entitas, relasi, enumerasi, constraint | Diganti V002 | - |
| V002 | logs/V002-erd.md | 17-11-2026:23:43 WIB | 18-11-2026:16:10 WIB | minor | Tabel `kost` menjadi `kosts`; kolom `users.remember_token`; `users.full_name` menjadi `users.name`; catatan tabel framework di luar cakupan | Diganti V003 | - |
| V003 | logs/V003-erd.md | 18-11-2026:16:10 WIB | 23-11-2026:20:33 WIB | minor | Seluruh nama tabel domain menjadi bentuk plural: `roles`, `whatsapp_verifications`, `kost_photos`, `facilities`, `kost_facilities`, `rooms`, `complaints`, `complaint_attachments`, `notifications`; tabel framework tetap di luar cakupan | Menyesuaikan konvensi plural snake_case agar migration dan model tidak menimpa nama tabel | `erd-schema-and-models` |
| V004 | logs/V004-erd.md | 23-11-2026:20:33 WIB | 25-11-2026:09:28 WIB | minor | Kolom `users.avatar_path` untuk foto profil (path relatif, bukan URL) | Menyimpan foto profil tanpa bergantung pada penyedia penyimpanan | `profile-avatar-and-role-home` |
| V005 | logs/V005-erd.md | 25-11-2026:09:28 WIB | 01-12-2026:08:31 WIB | major | `rooms` dan `kost_photos` diganti `room_types` dan `photos` berkategori; tambah `kost_documents`, master `rules`, `specifications`, pivot `kost_rules`, `room_type_facilities`, `room_type_rules`, `room_type_specifications`; tambah `facilities.scope` dan `facilities.icon`; buang `kosts.rules` dan `kosts.verification_document_path` | Tipe kamar sebagai unit yang diiklankan, master data terkurasi, dan dokumen izin per bangunan | `restructure-kost-catalog` |
| V006 | logs/V006-erd.md | 01-12-2026:08:31 WIB | 03-12-2026:14:47 WIB | minor | Catatan pencarian radius diperbarui menjadi 1–10 km dengan bawaan 1 km; tidak ada perubahan entitas atau kolom | Menyesuaikan catatan ERD dengan radius pencarian yang dapat dipilih | `public-kost-search` |
| V005 | logs/V005-erd.md | 25-11-2026:09:28 WIB | 29-11-2026:20:03 WIB | major | `rooms` dan `kost_photos` diganti `room_types` dan `photos` berkategori; tambah `kost_documents`, master `rules`, `specifications`, pivot `kost_rules`, `room_type_facilities`, `room_type_rules`, `room_type_specifications`; tambah `facilities.scope` dan `facilities.icon`; buang `kosts.rules` dan `kosts.verification_document_path` | Tipe kamar sebagai unit yang diiklankan, master data terkurasi, dan dokumen izin per bangunan | `restructure-kost-catalog` |
| V006 | logs/V006-erd.md | 29-11-2026:20:03 WIB | 03-12-2026:14:47 WIB | minor | Tambah `rules.icon` (varchar(64) NOT NULL, default `circle-alert`); unique `rules.name` menjadi indeks `lower(name)`; catat trigger kesesuaian `scope` pada `kost_rules` dan `room_type_rules` | Master peraturan menyimpan ikon untuk tampilan seragam dan penegakan ruang lingkup di basis data | `admin-manage-rules-with-icon-picker` |
| V007 | logs/V007-erd.md | 03-12-2026:14:47 WIB | 03-12-2026:22:33 WIB | minor | Unique `room_types (kost_id, name)` menjadi indeks unik parsial `where deleted_at is null`, sehingga nama tipe kamar terhapus lunak dapat dipakai ulang | Pengelolaan tipe kamar oleh Pemilik Kost membutuhkan pemakaian ulang nama setelah penghapusan lunak | `owner-manage-room-types` |
| V008 | erd.md | 03-12-2026:22:33 WIB | - | minor | Tambah `specifications.options` (json, nullable) untuk membatasi nilai spesifikasi pada pilihan baku | Spesifikasi Daya Listrik memakai satuan VA dengan pilihan 450, 900, 1.300, dan 2.200 VA | `owner-manage-room-types` |
| V008 | logs/V008-erd.md | 03-12-2026:22:33 WIB | 05-12-2026:18:14 WIB | minor | Tambah `specifications.options` (json, nullable) untuk membatasi nilai spesifikasi pada pilihan baku | Spesifikasi Daya Listrik memakai satuan VA dengan pilihan 450, 900, 1.300, dan 2.200 VA | `owner-manage-room-types` |
| V009 | logs/V009-erd.md | 05-12-2026:18:14 WIB | 06-12-2026:14:16 WIB | minor | Tambah tabel `favorites` (`user_id`, `room_type_id`, `created_at`, unique pasangan, indeks daftar) dengan foreign key cascade ke `users` dan `room_types`; status ketersediaan dihitung saat dibaca | Customer menyimpan tipe kamar favorit | `add-room-type-favorites` |
| V010 | logs/V010-erd.md | 06-12-2026:14:16 WIB | 09-12-2026:17:40 WIB | minor | Catatan `users.role_id` menjadi empat peran (customer, pemilik_kost, admin, super_admin) yang dibuat RoleSeeder; tidak ada perubahan entitas atau kolom | Peran `super_admin` ditambahkan sebagai peran keempat | `add-super-admin-and-user-management` |
| V011 | logs/V011-erd.md | 09-12-2026:17:40 WIB | 10-12-2026:13:17 WIB | minor | Tambah tiga kolom permintaan hapus pada `kosts` dan perbarui enumerasi tipe notifikasi sesuai nilai yang dipakai kode | Siklus permintaan hapus kost dan notifikasi keputusan Admin memerlukan dokumentasi skema terbaru | `add-owner-kost-lifecycle` |
| V012 | logs/V012-erd.md | 10-12-2026:13:17 WIB | 11-12-2026:14:04 WIB | minor | Tambah `room_types.status_before_freeze` (varchar(20), nullable) dan status tipe kamar `ditangguhkan` untuk pembekuan selama permintaan hapus kost menunggu | Status tipe kamar harus dapat dipulihkan persis setelah permintaan hapus dibatalkan atau ditolak | `add-kost-deletion-room-freeze` |
| V013 | erd.md | 11-12-2026:14:04 WIB | - | minor | Tambah `complaints.room_type_id` (uuid, nullable, FK ke `room_types.id`, set null saat tipe kamar dihapus) sebagai rujukan opsional tipe kamar yang dilaporkan | Aduan Laporan Kost perlu menunjuk kamar yang bermasalah agar Admin dapat menelusuri laporan sampai ke tipe kamar | `add-complaint-room-reference` |
