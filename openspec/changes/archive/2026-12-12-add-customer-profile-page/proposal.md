# Proposal

## Why

Fitur profil, unggah foto, dan ubah password sudah berjalan di `/settings/*`, tetapi Customer tidak punya jalan masuk: halaman Customer memakai layout publik tanpa sidebar Settings, dan dropdown `LandingNavbar` hanya memuat Dashboard (untuk Pemilik Kost/Admin) serta Keluar. Akibatnya FR-PRF-01, FR-PRF-02, dan FR-PRF-04 hanya dapat dipakai lewat URL manual, sementara halaman `/settings/*` bergaya sidebar aplikasi yang bukan konteks Customer. Customer juga belum punya cara mengisi nomor WhatsApp karena registrasi menyimpannya kosong, sedangkan FR-PRF-03 baru diperluas agar Customer dapat mengelola nomornya sendiri.

## What Changes

- Menambah halaman akun Customer di `/profile` dengan layout publik (`LandingNavbar` + footer), berisi kartu Profil (avatar, nama, email, nomor WhatsApp), kartu Keamanan (password lama, password baru, konfirmasi), dan kartu Hapus akun.
- Menambah isian nomor WhatsApp opsional pada kartu Profil Customer: nomor disimpan tanpa OTP, dinormalisasi ke awalan `62`, dan boleh dikosongkan kembali.
- Menambah route Customer `GET/PATCH /profile`, `PUT /profile/password`, dan `DELETE /profile` yang memakai `ProfileUpdateRequest`, `PasswordUpdateRequest`, dan `StoreImage` yang sudah ada.
- Mengalihkan Customer yang membuka `/settings/*` ke `/profile`; Pemilik Kost dan Admin tetap memakai `/settings/*` tanpa perubahan.
- Menambah item "Profil" pada dropdown `LandingNavbar` untuk Customer, mengarah ke `/profile`.
- Mengubah pengalihan setelah simpan profil dan hapus akun agar mengikuti halaman asal peran, tanpa mengubah aturan validasi, batas unggah, atau pemrosesan foto.
- Menyesuaikan `ProfileUpdateRequest` agar `whatsapp_number` hanya divalidasi dan disimpan untuk Customer; nilai itu dari Pemilik Kost dan Admin tetap diabaikan.
- Menambah helper `app/Support/WhatsappNumber.php` untuk normalisasi nomor ke awalan `62`, dipakai bersama registrasi dan profil.
- Menaikkan `docs/FunctionalRequirment/functional_requirment.md` ke V005: FR-PRF-03 diperluas ke Customer, V004 dibekukan ke `docs/FunctionalRequirment/logs/V004-functional_requirment.md`, dan `docs/FunctionalRequirment/release.md` mendapat baris V005.
- Tidak ada perubahan skema data atau `docs/ERD/erd.md`.

## Capabilities

### New Capabilities

Tidak ada.

### Modified Capabilities

- `profile/account-profile`: menambahkan letak halaman akun Customer di `/profile`, navigasi menuju halaman itu, pengalihan dari `/settings/*`, pemindahan kartu Hapus akun ke halaman Customer, dan isian nomor WhatsApp opsional bagi Customer; requirement nomor WhatsApp dipecah menjadi Customer yang dapat menyunting dan Pemilik Kost yang hanya membaca.
- `domain/identity-accounts`: nomor WhatsApp Customer boleh kosong atau terisi, sementara Admin tetap kosong dan Pemilik Kost tetap wajib terisi.

## Impact

- `routes/web.php`, `routes/settings.php`: route Customer baru dan pengalihan halaman Settings.
- `app/Http/Controllers/Settings/ProfileController.php`, `app/Http/Controllers/Settings/SecurityController.php`: tujuan redirect menurut peran; atau controller Customer tipis yang memakai request dan action yang sama.
- `app/Http/Requests/Settings/ProfileUpdateRequest.php`: aturan `whatsapp_number` untuk Customer; `app/Actions/Fortify/CreateNewUser.php`: memakai helper normalisasi.
- `resources/js/pages/customer/profile.tsx` baru, `resources/js/app.tsx` (layout `null`), `resources/js/components/landing/landing-navbar.tsx` (item Profil), dan komponen `DeleteUser` yang dipakai ulang.
- `tests/Feature/Settings/ProfileUpdateTest.php`, `tests/Feature/Settings/SecurityTest.php`, ditambah test baru untuk halaman Customer, pengalihan, dan nomor WhatsApp Customer.
- `docs/FunctionalRequirment/functional_requirment.md` (V005), `docs/FunctionalRequirment/logs/V004-functional_requirment.md`, dan `docs/FunctionalRequirment/release.md`.
- Tidak ada migrasi atau dependensi baru.
