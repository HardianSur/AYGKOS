# Proposal

## Why

Beberapa halaman inti masih menyisakan gesekan penggunaan dan sisa branding starter Laravel: Admin tidak dapat mencari aduan di luar penyaring status/kategori, sidebar Admin dan Pemilik Kost masih memuat menu eksternal "Repository" dan "Documentation" serta belum dikelompokkan, Pemilik Kost harus membuka formulir penuh hanya untuk memperbarui kamar tersedia, Guest yang menekan favorit atau Laporkan pada detail kost langsung dilempar ke halaman masuk alih-alih melihat dialog login yang menjelaskan aksinya, dan aset ikon tab serta logo email masih memakai branding Laravel. Semua perbaikan ini kecil, independen, dan menutup celah polish sebelum fitur lanjutan dibangun.

## What Changes

- Halaman antrean aduan Admin (`/admin/complaints`) mendapat isian pencarian `q` yang menyaring aduan berdasarkan judul, deskripsi, nama/email pengadu, dan nama kost, dapat dikombinasikan dengan penyaring `status` dan `category`, serta bertahan pada URL dan paginasi. Halaman "Aduan Saya" tidak berubah.
- Sidebar Admin, Super Admin, dan Pemilik Kost menghapus menu `Repository` dan `Documentation` (termasuk duplikatnya pada navigasi atas). Sidebar Admin/Super Admin dikelompokkan menjadi dua grup: **Operasional** (Verifikasi Kost, Aduan) dan **Manajemen** (Pengguna, Fasilitas, Peraturan), dengan Dashboard di atas grup; sidebar Pemilik Kost tetap menampilkan menu perannya tanpa menu eksternal.
- Setiap kartu tipe kamar yang tidak dibekukan pada halaman tipe kamar Pemilik Kost menampilkan tombol aksi cepat untuk mengubah `available_rooms` lewat dialog (termasuk kartu dengan `available_rooms = 0`). Penyimpanan hanya mengubah `available_rooms` dengan validasi bilangan bulat antara 0 dan `total_rooms`, tanpa menyentuh fasilitas, peraturan, spesifikasi, foto, atau data pokok lain; aksi tetap ditolak saat kost dibekukan atau oleh bukan pemilik.
- Pada halaman detail tipe kamar, Guest yang menekan aksi favorit (tipe utama maupun tipe lain) atau tombol **Laporkan** melihat dialog login yang menjelaskan aksi tersebut. Tautan masuk di dialog membawa parameter `redirect` kembali ke detail tipe kamar; tidak ada favorit atau aduan yang tersimpan sebelum masuk.
- Ikon tab publik (`favicon.svg`, `favicon.ico`, `apple-touch-icon.png`) diganti memakai logo rumah AYGKOS yang sama dengan `AppLogoIcon`. Header email AYGKOS menampilkan logo rumah AYGKOS, bukan logo Laravel, dan nama cadangan judul aplikasi pada HTML memakai AYGKOS. `docs/AYGKOS-Kost-Landing-Page/public/favicon.png` diabaikan karena duplikat tak terpakai.

## Capabilities

### New Capabilities

- `ui/app-navigation`: susunan sidebar dan navigasi utama per peran, termasuk grup menu Admin/Super Admin dan larangan menu eksternal bawaan starter.
- `ui/brand-identity`: identitas visual AYGKOS pada ikon tab peramban, judul cadangan dokumen HTML, dan header email.

### Modified Capabilities

- `admin/complaint-handling`: antrean aduan menerima pencarian teks bebas `q` yang dapat digabung dengan penyaring status dan kategori.
- `owner/room-type-management`: aksi cepat mengubah kamar tersedia dari daftar tipe kamar tanpa formulir penuh.
- `customer/favorites`: Guest yang memilih favorit pada halaman detail kost melihat dialog login, bukan langsung diarahkan ke halaman login.
- `complaint/submission`: Guest yang menekan Laporkan pada detail tipe kamar melihat dialog login, bukan langsung diarahkan ke halaman login.

## Impact

- Backend: `app/Http/Controllers/Admin/ComplaintController.php`, `app/Http/Controllers/Owner/RoomTypeController.php`, aksi/request baru untuk ubah cepat `available_rooms`, `routes/web.php`, `config/app.php` nama cadangan, serta tampilan email kustom (publish/override header mail).
- Frontend: `resources/js/pages/admin/complaints/index.tsx`, `resources/js/pages/owner/kosts/types/index.tsx`, `resources/js/components/favorite-button.tsx`, `resources/js/pages/kosts/show.tsx`, `resources/js/components/kost/other-room-types.tsx`, `resources/js/components/app-sidebar.tsx`, `resources/js/components/nav-main.tsx`, `resources/js/components/nav-footer.tsx`, `resources/js/components/app-header.tsx`, `resources/js/components/kost/whatsapp-button.tsx` (pola dialog login).
- Aset & view: `public/favicon.svg`, `public/favicon.ico`, `public/apple-touch-icon.png`, `resources/views/app.blade.php`, `resources/views/vendor/mail/`.
- Tes terdampak/baru: `tests/Feature/Admin/ComplaintTest.php`, `tests/Feature/Owner/RoomTypeManagementTest.php`, `tests/Feature/Customer/FavoriteDetailTest.php`, `tests/Feature/Search/RoomTypeDetailTest.php`, plus tes baru untuk branding email dan aset ikon.
- Tidak mengubah `docs/ERD/erd.md` maupun `docs/FunctionalRequirment/functional_requirment.md`.
- Tidak ada dependensi baru; ikon dibuat dari path logo rumah yang sudah ada.
