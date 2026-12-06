# Proposal

## Why

FR-PRF-03 mewajibkan nomor WhatsApp Pemilik Kost yang baru berlaku setelah diverifikasi lewat kode OTP, tetapi belum ada jalan untuk memulainya: halaman profil hanya menampilkan nomor sebagai teks, dan `OtpService::verify()` menolak verifikasi begitu `whatsapp_verified_at` terisi. Tanpa alur dua fase, menyimpan nomor baru langsung akan mengunci Pemilik Kost dari login karena login mensyaratkan nomor terverifikasi.

## What Changes

- Menambah `POST /settings/profile/whatsapp` untuk Pemilik Kost: nomor baru dinormalisasi ke awalan `62`, divalidasi format, keunikan, dan berbeda dari nomor sekarang, lalu kode OTP dikirim ke nomor baru tanpa mengubah `users.whatsapp_number` dan `whatsapp_verified_at`.
- Memakai ulang halaman `/verify-whatsapp`: halaman menampilkan nomor baru yang tertunda, kirim ulang memakai nomor itu, dan verifikasi yang berhasil menukar `users.whatsapp_number` lalu memperbarui `whatsapp_verified_at`.
- Menambahkan `OtpService::pendingNumber()` dan mengizinkan `verify()` menyelesaikan verifikasi nomor tertunda walaupun akun sudah terverifikasi; nomor yang sudah dipakai akun lain ditolak saat penukaran.
- Mengembalikan pengguna ke halaman profil setelah verifikasi perubahan nomor, sementara verifikasi registrasi tetap kembali ke dashboard.
- Menampilkan tombol "Ubah nomor" dan keadaan "menunggu verifikasi" pada halaman profil Settings; nomor lama tetap aktif dan tetap dipakai tautan WhatsApp sampai verifikasi berhasil.
- Tidak ada perubahan skema data; `whatsapp_verifications.target_number` sudah menyimpan nomor tujuan terpisah.
- Change ini bergantung pada `add-customer-profile-page` (FR V005) dan harus diarsipkan setelah change itu.

## Capabilities

### New Capabilities

Tidak ada.

### Modified Capabilities

- `profile/account-profile`: nomor WhatsApp Pemilik Kost dapat diubah lewat alur OTP, dengan nomor lama tetap berlaku sampai verifikasi berhasil.
- `auth/verification`: verifikasi OTP dapat menukar nomor WhatsApp tertunda dan menolak nomor yang sudah dipakai akun lain.

## Impact

- `routes/settings.php`: route permintaan perubahan nomor dengan throttle dan penjagaan peran.
- `app/Http/Requests/Settings/WhatsappChangeRequest.php` baru; `app/Http/Controllers/Settings/ProfileController.php` untuk aksi permintaan perubahan.
- `app/Http/Controllers/Auth/WhatsappVerificationController.php`, `app/Services/Otp/OtpService.php`, `app/Services/Otp/OtpResult.php`: nomor tertunda, penukaran nomor, dan hasil `NumberTaken`.
- `resources/js/pages/settings/profile.tsx`: tombol "Ubah nomor", form nomor baru, dan keadaan menunggu verifikasi.
- `resources/js/pages/auth/verify-whatsapp.tsx`: teks yang membedakan verifikasi registrasi dan perubahan nomor.
- `tests/Feature/Owner/WhatsappChangeTest.php` baru dan penyesuaian `tests/Feature/Auth/WhatsappVerificationTest.php`.
- Tidak mengubah `docs/ERD/erd.md` maupun `docs/FunctionalRequirment/functional_requirment.md`; FR V005 sudah ditangani `add-customer-profile-page`.
