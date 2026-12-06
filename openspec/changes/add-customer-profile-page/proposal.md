# Proposal

## Why

Fitur profil, unggah foto, dan ubah password sudah berjalan di `/settings/*`, tetapi Customer tidak punya jalan masuk: halaman Customer memakai layout publik tanpa sidebar Settings, dan dropdown `LandingNavbar` hanya memuat Dashboard (untuk Pemilik Kost/Admin) serta Keluar. Akibatnya FR-PRF-01, FR-PRF-02, dan FR-PRF-04 hanya dapat dipakai lewat URL manual, sementara halaman `/settings/*` bergaya sidebar aplikasi yang bukan konteks Customer.

## What Changes

- Menambah halaman akun Customer di `/profile` dengan layout publik (`LandingNavbar` + footer), berisi kartu Profil (avatar, nama, email), kartu Keamanan (password lama, password baru, konfirmasi), dan kartu Hapus akun.
- Menambah route Customer `GET/PATCH /profile`, `PUT /profile/password`, dan `DELETE /profile` yang memakai `ProfileUpdateRequest`, `PasswordUpdateRequest`, dan `StoreImage` yang sudah ada.
- Mengalihkan Customer yang membuka `/settings/*` ke `/profile`; Pemilik Kost dan Admin tetap memakai `/settings/*` tanpa perubahan.
- Menambah item "Profil" pada dropdown `LandingNavbar` untuk Customer, mengarah ke `/profile`.
- Mengubah pengalihan setelah simpan profil dan hapus akun agar mengikuti halaman asal peran, tanpa mengubah aturan validasi, batas unggah, atau pemrosesan foto.
- Menyesuaikan test profil dan password untuk jalur Customer yang baru, serta menambah test pengalihan `/settings/*` dan penjagaan peran.
- Tidak ada perubahan skema data, `docs/ERD/erd.md`, atau `docs/FunctionalRequirment/functional_requirment.md`; FR-PRF-01/02/04 sudah mencakup perilakunya.

## Capabilities

### New Capabilities

Tidak ada.

### Modified Capabilities

- `profile/account-profile`: menambahkan letak halaman akun Customer di `/profile`, navigasi menuju halaman itu, pengalihan dari `/settings/*`, dan pemindahan kartu Hapus akun ke halaman Customer; requirement profil, foto, dan nomor WhatsApp yang ada tidak berubah.

## Impact

- `routes/web.php`, `routes/settings.php`: route Customer baru dan pengalihan halaman Settings.
- `app/Http/Controllers/Settings/ProfileController.php`, `app/Http/Controllers/Settings/SecurityController.php`: tujuan redirect menurut peran; atau controller Customer tipis yang memakai request dan action yang sama.
- `resources/js/pages/customer/profile.tsx` baru, `resources/js/app.tsx` (layout `null`), `resources/js/components/landing/landing-navbar.tsx` (item Profil), dan komponen `DeleteUser` yang dipakai ulang.
- `tests/Feature/Settings/ProfileUpdateTest.php`, `tests/Feature/Settings/SecurityTest.php`, ditambah test baru untuk halaman Customer dan pengalihan.
- Tidak ada migrasi, dependensi baru, atau perubahan dokumen versi.
