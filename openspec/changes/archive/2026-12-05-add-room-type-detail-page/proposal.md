# Proposal

## Why

Customer belum punya halaman detail untuk melihat satu tipe kamar secara utuh. Kartu pencarian dan favorit masih menautkan ke beranda karena rute detail belum ada (FR-SRC-08). Template Figma sudah menyiapkan susunan halaman detail, sehingga pekerjaan ini memindahkan template itu ke aplikasi dengan data nyata dan satu unit keputusan: tipe kamar.

## What Changes

- Halaman detail baru per **tipe kamar** pada `GET /kosts/{kost}/tipe/{roomType}`, hanya untuk tipe kamar `aktif` pada kost `disetujui` milik pemilik aktif. Tipe kamar `nonaktif`, kost nonpublik, atau pasangan kost/tipe yang tidak cocok menghasilkan 404.
- Halaman menampilkan nama kost, nama tipe kamar, harga per bulan, kamar tersedia, spesifikasi, fasilitas kamar, aturan khusus, catatan, deskripsi kost, fasilitas umum, aturan kost, peta lokasi, dan nama pemilik.
- Galeri menampilkan maksimal lima foto: satu foto besar dan empat thumbnail. Foto kelima diberi overlay `Lihat Semua Foto` yang membuka dialog berisi seluruh foto halaman, dikelompokkan per kategori (`bangunan`, `kamar`, `kamar_mandi`, `fasilitas_umum`). Grup kosong tidak ditampilkan, dan dialog tidak berpindah halaman atau mengubah URL.
- Cakupan foto halaman: foto milik tipe kamar ini ditambah foto level kost. Foto kamar milik tipe kamar lain tidak ditampilkan.
- Opsi periode pembayaran dihapus. Harga ditampilkan sebagai harga per bulan langsung dari `room_types.price_per_month`.
- Section kost lain di sekitar diganti menjadi **tipe kamar lain pada kost yang sama**, berisi kartu tipe kamar aktif lain dan tautan ke halaman detailnya. Section disembunyikan bila tidak ada tipe lain.
- Section `Lokasi sekitar` menampilkan maksimal tiga tempat terdekat dari Geoapify Places, satu per kategori whitelist, di-cache tujuh hari. Section disembunyikan bila permintaan gagal atau hasil kosong.
- Breadcrumb menjadi `Beranda > Cari Kost > {kota} > {nama kost} > {tipe kamar}`. Tautan kota memakai filter baru `kota` pada halaman pencarian.
- Tombol `Hubungi Pemilik` mengikuti template: tautan `wa.me` langsung dengan draf pesan berisi nama kost dan nama tipe kamar, tanpa login dan tanpa pilihan Ajukan Sewa. FR-KTK-02, FR-KTK-03, FR-KTK-04, dan FR-KTK-06 ditunda.
- Kartu landing dan pencarian menautkan ke detail tipe kamar termurah aktif milik kost.
- `docs/ARCHITECTURE.md` diperbarui agar route, alur kontak, filter kota, dan galeri tidak lagi bertentangan dengan implementasi.
- **BREAKING**: rute detail kost per-kost yang direncanakan di `docs/ARCHITECTURE.md` tidak dibuat; penggantinya adalah rute detail per tipe kamar.

## Capabilities

### New Capabilities

- `platform/nearby-places`: pengambilan tempat terdekat dari penyedia Places, kriteria kategori, batas jumlah, cache, dan perilaku saat gagal.

### Modified Capabilities

- `domain/kost-catalog`: halaman detail per tipe kamar, galeri lima foto dengan dialog berkelompok, section tipe kamar lain, dan tombol WhatsApp langsung menggantikan ketentuan Ajukan Sewa.
- `search/kost-search`: filter `kota` exact match yang bertahan pada paginasi dan perubahan filter lain.

## Impact

- Route, controller publik, Form Request pencarian, dan props Inertia untuk detail tipe kamar; halaman baru `resources/js/pages/kosts/show.tsx` beserta komponen galeri, tipe kamar lain, dan lokasi sekitar.
- Perubahan tautan pada kartu landing, kartu pencarian, ringkasan marker, dan kartu favorit menuju detail tipe kamar.
- `docs/ARCHITECTURE.md` bagian §5.1, §5.5, §5.6, §6.2, §6.3, §6.4, dan §12.
- Tidak ada perubahan skema, ERD, atau migrasi. Tidak ada dependensi paket baru. Geoapify Places memakai `GEOAPIFY_API_KEY` yang sudah ada dan cache aplikasi.
- `docs/FunctionalRequirment/functional_requirment.md` tidak diubah pada change ini. FR-SRC-08 (detail per kost) dan FR-KTK-02/03/04/06 (dua pilihan kontak dan login Guest) tetap V004 dan memerlukan revisi terpisah agar selaras dengan keputusan mengikuti template.
- Change `add-room-type-favorites` grup 5 bergantung pada halaman ini untuk penanda favorit per tipe kamar.
- Data demo saat ini hanya menyediakan satu foto kamar dan satu foto bangunan per kost, sehingga galeri penuh tidak akan berisi banyak foto sampai seeder atau data pemilik ditambah.
