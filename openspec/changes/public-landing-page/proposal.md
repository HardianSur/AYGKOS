# Proposal

## Why

Saat ini `/` menampilkan halaman selamat datang bawaan Laravel, sedangkan Customer yang sudah masuk hanya melihat judul sapaan di `resources/js/pages/home.tsx` tanpa jalan menuju daftar kost. Akibatnya pengunjung pertama, dan Customer yang ingin mencari kost, sama-sama tidak punya halaman awal yang berguna. Arah desain (`docs/DESIGN.md`) dan token merek sudah tersedia, tetapi belum ada satu halaman publik yang memakainya.

## What Changes

- `/` menjadi halaman landing publik untuk Guest dan seluruh peran yang sudah masuk; `resources/js/pages/welcome.tsx` dan `resources/js/pages/home.tsx` dihapus.
- **BREAKING** Customer yang membuka `/dashboard` dialihkan ke `/`. `/dashboard` tetap menampilkan dashboard aplikasi untuk Pemilik Kost dan Admin.
- Landing baru: navbar (sadar status masuk), hero dengan panel pencarian, daftar kost terbaru, dan footer.
- Panel pencarian pada landing **tampil tetapi belum dapat dipakai**: tombol kirim dinonaktifkan dan diberi keterangan "Pencarian segera hadir". Pencarian, filter, urutan, dan peta hasil adalah FR-SRC-01 s.d. FR-SRC-09 (M3.2) dan dibangun di change terpisah.
- Daftar "Kost terbaru" memakai data katalog nyata: hanya kost berstatus `disetujui` milik Pemilik Kost berakun aktif, harga mulai dari tipe kamar `aktif` termurah, jumlah kamar dari penjumlahan `available_rooms` tipe kamar `aktif`. Tidak ada data karangan.
- Bagian "Lokasi populer" memakai kota yang benar-benar ada pada kost terbaru tersebut, ditampilkan sebagai kartu foto (`public/images/landing/city-<slug>.webp`, disediakan pemilik proyek) dan disembunyikan bila kosong. Kota tanpa foto tetap tampil bernama tanpa gambar.
- Kartu kost menampilkan badge "Baru" dari `created_at` ≤ 14 hari dan paling banyak empat ikon fasilitas dari `facilities.icon` lewat `resources/js/components/facility-icon.tsx` yang sudah ada.
- Hero menampilkan ringkasan data nyata (jumlah kost tampil dan jumlah kota) menggantikan peta mini Figma; tidak ada marker, radius, atau klaim lokasi.
- Navbar memuat tautan anchor ke bagian yang benar-benar dirender ("Beranda", "Cari Kost", "Rekomendasi"); tidak ada tautan bagian yang kosong.
- Tidak ada tautan "Lihat semua" atau tombol panah ke halaman hasil: tujuan itu baru ada di FR-SRC (M3.2).
- Token warna, tipografi, dan elevasi memakai `resources/css/app.css` yang sudah ada. Token, font, ikon, dan logika tema dari export Figma **tidak** ikut dipindahkan.
- Aset foto dari export dipindahkan ke `public/images/landing/` dalam format WebP berukuran ganda; folder `docs/AYGKOS Kost Landing Page/` dihapus dari repo.

Di luar cakupan: pencarian lokasi, filter, urutan, halaman daftar hasil, peta hasil, halaman detail kost, kontak WhatsApp, panel Customer (aduan/notifikasi), dan halaman "Cara Kerja".

## Capabilities

### New Capabilities

- `landing/home`: halaman awal publik di `/` — susunan bagian, isi navbar menurut status masuk, perilaku panel pencarian yang belum aktif, sumber data daftar kost terbaru, dan aturan bahwa `/` dapat dibuka semua orang.

### Modified Capabilities

- `dashboard/role-home`: requirement "Customer melihat halaman sapaan sementara" dihapus; Customer yang membuka `/dashboard` dialihkan ke `/`. Requirement akses dashboard, peran Pemilik Kost/Admin, tujuan setelah masuk, `/admin/dashboard`, dan navigasi sidebar tidak berubah.

## Impact

- Route: `routes/web.php` (`/` memakai controller baru; cabang Customer pada `/dashboard` menjadi redirect).
- Controller baru: `app/Http/Controllers/LandingController.php`.
- Halaman: `resources/js/pages/landing.tsx` baru; `welcome.tsx` dan `home.tsx` dihapus. `resources/js/app.tsx` aturan layout disesuaikan.
- Kueri: `App\Models\Kost`, `App\Models\RoomType`, `App\Models\Photo` (Eloquent, tanpa API baru).
- Aset: `public/images/landing/` baru; `docs/AYGKOS Kost Landing Page/` dihapus.
- Tes: `tests/Feature/DashboardTest.php` (skenario sapaan Customer), `tests/Feature/ExampleTest.php` (assertInertia komponen baru), satu tes baru untuk landing.
- Spec: `openspec/specs/dashboard/role-home/spec.md` berubah; tidak menyentuh `docs/ERD/erd.md` (tetap V003) maupun `docs/FunctionalRequirment/functional_requirment.md`.
- Tidak ada dependensi npm/composer baru.