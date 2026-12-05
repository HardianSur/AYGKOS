# Proposal

## Why

Customer belum punya cara menyimpan tipe kamar yang menarik minatnya. Setiap kali kembali ke aplikasi, ia harus mengulang pencarian dan membuka detail kost satu per satu. Daftar favorit memberi titik awal yang stabil tanpa mengubah data kost atau kamar.

## What Changes

- Customer dapat menambahkan dan menghapus favorit pada satu **tipe kamar** (`RoomType`), bukan pada kost.
- Favorit tersimpan permanen selama Customer tidak menghapusnya. Kondisi sementara pada tipe kamar atau kost tidak menghapus baris favorit.
- Halaman daftar favorit menampilkan tiga status yang dihitung saat dibaca: `tersedia`, `penuh`, dan `tidak tersedia`.
  - `tersedia`: tipe kamar `aktif`, `available_rooms > 0`, kost `disetujui`, pemilik aktif, dan keduanya belum dihapus lunak.
  - `penuh`: tipe kamar `aktif` dan kost publik, tetapi `available_rooms = 0`.
  - `tidak tersedia`: tipe kamar nonaktif atau terhapus lunak, kost tidak publik atau terhapus lunak, atau pemilik nonaktif.
- Item `penuh` dan `tidak tersedia` tetap ditampilkan pada daftar, bukan disembunyikan, dan tetap dapat dihapus Customer.
- Penambahan favorit bersifat idempoten; pasangan Customer dan tipe kamar hanya tersimpan satu kali.
- Kartu kost pada halaman landing dan pencarian menampilkan ikon favorit. Ikon menyimpan tipe kamar aktif termurah yang tampil pada kartu dan menandai kartu saat favorit tersimpan.
- Navbar publik hanya berisi Beranda, Cari Kost, dan Favorit; menu Favorit mengarah ke daftar favorit dan Guest diarahkan ke login lebih dulu.
- Daftar favorit dapat disaring berdasarkan tipe kost, menghapus beberapa favorit sekaligus lewat checkbox, dan menautkan WhatsApp pemilik dengan pesan awal.
- Guest yang memilih favorit di halaman detail diarahkan ke login lalu kembali ke halaman detail kost. Guest yang memilih ikon pada kartu melihat dialog login. Favorit tidak disimpan sebelum login.

Di luar scope: notifikasi saat kamar kembali tersedia, favorit pada tingkat kost, dan pencarian di dalam daftar favorit.

## Capabilities

### New Capabilities

- `customer/favorites`: penyimpanan, penghapusan, dan daftar favorit tipe kamar milik Customer beserta status ketersediaan real-time.

### Modified Capabilities

- `domain/persistence-conventions`: tabel `favorites` ditambahkan ke daftar tabel sekali tulis dan daftar model yang mengikuti konvensi penamaan.

## Impact

- Tabel baru `favorites` pada ERD target **V009**. Tabel `favorites` berisi `user_id`, `room_type_id`, `created_at`, tanpa `updated_at` dan tanpa `deleted_at`; foreign key `cascade` ke `users` dan `room_types`.
- FR target **V004** dengan kode baru `FR-FAV-01` sampai `FR-FAV-03`.
- Model `Favorite`, relasi `User::favorites()` dan `Favorite::roomType()`, migration, factory, serta seeder opsional.
- Route Customer: `GET /favorites?tipe=`, `POST /favorites/{roomType}`, `DELETE /favorites` (massal), `DELETE /favorites/{favorite}`; controller, Form Request, dan Policy kepemilikan.
- Halaman Inertia `customer/favorites/index` dan penanda favorit pada halaman detail kost.
- `docs/ROADMAP.md` fase baru M3.3 setelah M3.2. Halaman detail kost (M3.2) belum ada, sehingga penanda favorit belum punya titik masuk sampai fase itu selesai.
- Tidak ada dependensi baru.
