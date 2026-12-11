# Design

## Context

Lihat `proposal.md` — Why. Batasan teknis dari kode saat ini:

- `complaints` sudah punya `kost_id` (`nullOnDelete`) tetapi tidak ada kolom tipe kamar. Model `Complaint` memakai `HasUuids`, relasi `kost()` dengan `withDefault()`.
- `SubmitComplaint` menulis aduan + lampiran dalam satu transaksi dan mengosongkan `kost_id` untuk kategori non-`laporan_kost`.
- `StoreComplaintRequest::after()` memvalidasi kost terhadap scope `tampilKatalog()`.
- `ComplaintController::create()` hanya mengirim `categories`; `RoomTypeDetailController` mengirim `loginRedirect` (pola guest→login sudah dipakai `FavoriteButton`).
- `DemoDataSeeder::purge()` menghapus kost demo lewat query builder lalu `forceDelete()` akun demo. `complaints.user_id` memakai `restrictOnDelete`, sehingga aduan milik akun demo harus dihapus sebelum akunnya, atau `forceDelete` gagal.
- `complaints.room_type_id` harus `nullOnDelete` seperti `kost_id`; `favorites.room_type_id` memakai `cascadeOnDelete`, jadi rollback penghapusan tipe kamar tidak boleh mengandalkan cascade dari aduan.

## Goals / Non-Goals

- Goals: rujukan tipe kamar opsional yang tahan hapus, jalur Laporkan dari detail tipe kamar tanpa route baru, seeder demo bervariasi tiga bulan + aduan.
- Non-Goals: mengubah `laporan_kost` menjadi wajib ber-room; menghapus `KostCombobox`; menyimpan snapshot nama kost/tipe kamar (rujukan tetap FK, kosong saat dihapus mengikuti pola `kost_id`).

## Decisions

- **Kolom `room_type_id` FK nullOnDelete, bukan snapshot teks.** Konsisten dengan `kost_id`; aduan tetap ada saat entitas dirujuk hilang. Alternatif snapshot nama ditolak: menambah kolom duplikat tanpa kebutuhan jelas.
- **Jalur Laporkan memakai `/complaints/create?kost=<uuid>&room=<uuid>`, bukan route baru.** `create()` membaca query, memuat kost (scope katalog) dan tipe kamar (milik kost) lalu mengirim prop `locked` (kost + tipe kamar) ke form. Guest ditangani middleware auth yang sudah ada; `loginRedirect` detail mengarahkan kembali ke halaman detail, sama seperti tombol favorit.
- **Validasi milik-kost di `after()`.** `room_type_id` divalidasi sebagai UUID lalu dicek `RoomType::whereKey(...)->where('kost_id', kost_id)->exists()`; `kost_id` tetap wajib untuk `laporan_kost`. Jika query tidak membawa `room` (jalur umum), `room_type_id` boleh kosong.
- **Form menerima dua mode.** Prop opsional `locked: {kost, room}`; bila ada, `ComplaintForm` menyembunyikan `KostCombobox` dan kategori, menampilkan kost+tipe kamar sebagai teks tetap, dan mengirim `kost_id`+`room_type_id` tersembunyi. Tanpa prop, perilaku sekarang dipertahankan persis.
- **Seeder: tanggal tiga bulan via satu helper.** Fungsi `spreadDate(int $index, int $total)` memetakan indeks ke `now()->startOfMonth()->subMonths(2 - bucket)` + offset hari, dengan `bucket = index * 3 / total`. `buildKosts()` dan `insertRoomTypes()` memakai hasilnya; `reviewed_at` dihitung relatif ke `created_at` kost (bukan `now()`).
- **Seeder aduan menyatu ke `DemoDataSeeder`, dalam transaksi yang sama.** Aduan dibuat setelah kost/room/favorit supaya bisa memilih tipe kamar demo; `purge()` menghapus `complaints` akun demo lebih dulu (query builder `whereIn('user_id', $demoUserIds)`), lalu kost, lalu akun. Aduan demo dikenali lewat `user_id` akun demo, tidak perlu kolom penanda baru.
- **Aduan demo memakai kategori/status penuh dan campuran dengan/tanpa room**, `created_at` memakai `spreadDate` dan tidak boleh lebih awal dari kost yang dirujuk (dipilih dari kost ber-bucket sama atau lebih lama).

## Risks / Trade-offs

- [Purge urutan salah → `forceDelete` gagal karena FK restrict] → hapus `complaints` demo sebelum pengguna; tambahkan ke `purge()` sebelum `delete kosts`.
- [`create()` memuat kost/room di query tapi `store()` tidak menerima `room_type_id`] → tambahkan ke `rules()` dan `SubmitComplaint` agar tersimpan.
- [Kost/room yang dipilih lewat query tidak lolos scope katalog saat store] → validasi `after()` memakai scope yang sama dengan `kosts()` search agar jalur Laporkan dan jalur umum konsisten.
- [Aduan demo merujuk tipe kamar yang lalu terhapus lunak] → pilih hanya tipe kamar aktif (`tampilDetail`) saat membangun aduan.

## Migration Plan

1. Migrasi `add_room_type_id_to_complaints_table`: tambah `foreignUuid('room_type_id')->nullable()->constrained('room_types')->nullOnDelete()->after('kost_id')`. Down: drop kolom.
2. Deploy kode; kolom nullable sehingga baris lama aman.
3. Rollback: drop kolom (rujukan tipe kamar hilang, aduan tetap utuh).
4. `DemoDataSeeder` idempoten; jalankan ulang eksplisit pada basis data demo untuk memuat sebaran tiga bulan dan aduan.

## Open Questions

- (tidak ada; semua keputusan yang memengaruhi spec sudah dikunci di percakapan)