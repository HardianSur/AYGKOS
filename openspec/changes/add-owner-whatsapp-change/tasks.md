# Tasks

## 1. Layanan OTP untuk nomor tertunda

- [x] 1.1 Ubah `OtpService::issue()` menjadi `bool` yang mengembalikan `false` saat cooldown atau batas kirim per jam belum terlewati, dan sesuaikan pemanggil lama tanpa mengubah alur registrasi; verifikasi `php artisan test --filter=WhatsappVerificationTest` dan `php artisan test --filter=RegistrationTest` hijau.
- [x] 1.2 Tambahkan `OtpService::pendingNumber()` yang mengembalikan nomor tujuan baris aktif: nomor tujuan apa pun untuk akun belum terverifikasi, dan hanya nomor yang berbeda dari nomor sekarang untuk akun terverifikasi; verifikasi dengan test baru di `tests/Feature/Owner/WhatsappChangeTest.php` yang memeriksa hasil untuk akun terverifikasi, akun belum terverifikasi, dan tanpa baris aktif.
- [x] 1.3 Ubah `OtpService::verify()` agar memakai nomor tujuan baris aktif: kembalikan `AlreadyVerified` hanya bila nomor tujuan sama dengan nomor sekarang, periksa ulang keunikan nomor sebelum menyimpan, dan tambahkan `OtpResult::NumberTaken`; verifikasi test menukar nomor, kode salah tidak menukar, dan nomor milik akun lain menghasilkan `NumberTaken`.

## 2. Permintaan perubahan nomor

- [x] 2.1 Buat `app/Http/Requests/Settings/WhatsappChangeRequest.php` yang menormalisasi nomor dengan `App\Support\WhatsappNumber::normalize()` dan mewajibkan `^628[0-9]{7,11}$`, unik dengan `ignore($user->id)`, serta `different` dari nomor sekarang; verifikasi dengan test validasi format, duplikat, dan nomor sama.
- [x] 2.2 Tambahkan aksi `requestWhatsappChange` pada `app/Http/Controllers/Settings/ProfileController.php`: panggil `issue()` ke nomor baru, kembalikan galat tunggu bila `false`, set penanda sesi `whatsapp.change`, dan arahkan ke halaman verifikasi; verifikasi test nomor lama tidak berubah, baris verifikasi memakai nomor baru, dan cooldown menampilkan sisa detik.
- [x] 2.3 Daftarkan `POST /settings/profile/whatsapp` di `routes/settings.php` dengan middleware `auth`, `verified`, `role:pemilik_kost`, dan `throttle:6,1`; verifikasi `php artisan route:list --name=profile.whatsapp` menampilkan route dengan middleware yang benar dan tamu/Customer menerima pengalihan atau 403.

## 3. Halaman verifikasi dipakai ulang

- [x] 3.1 Ubah `WhatsappVerificationController::show()` agar tidak mengalihkan akun terverifikasi ke dashboard ketika `pendingNumber()` ada, dan memakai nomor tertunda untuk nomor yang disamarkan; verifikasi test halaman verifikasi menampilkan nomor baru yang tertunda.
- [x] 3.2 Ubah `resend()` agar mengirim kode ke nomor tertunda dan menolak dengan pesan yang jelas bila tidak ada nomor tujuan; verifikasi test kirim ulang memakai nomor baru, bukan nomor lama.
- [x] 3.3 Ubah `store()` agar mengarahkan ke halaman profil ketika penanda sesi `whatsapp.change` ada lalu menghapus penanda itu, dan tetap ke dashboard untuk verifikasi registrasi; verifikasi test tujuan redirect pada kedua alur.

## 4. UI halaman profil Settings

- [x] 4.1 Tambahkan tombol "Ubah nomor" dan form nomor baru pada `resources/js/pages/settings/profile.tsx`, tampilkan nomor lama sebagai nomor aktif, dan tampilkan nomor tertunda sebagai "menunggu verifikasi" beserta tautan ke halaman verifikasi; verifikasi `npm run types:check` dan `npm run check` lolos.
- [x] 4.2 Sesuaikan teks `resources/js/pages/auth/verify-whatsapp.tsx` agar membedakan verifikasi registrasi dan perubahan nomor tanpa mengubah mekanisme kode; verifikasi `npm run check` dan `npm run types:check` lolos.
- [x] 4.3 Periksa manual di lebar 360 px dan desktop, mode terang dan gelap: form nomor tidak meluber, galat terbaca, tombol dapat dijangkau keyboard, dan keadaan menunggu verifikasi menampilkan nomor lama serta nomor baru dengan benar.

## 5. Gate integrasi

- [x] 5.1 Jalankan `composer test` dan perbaiki setiap temuan sampai hijau.
- [x] 5.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`; perbaiki setiap temuan sampai ketiganya lolos.
- [x] 5.3 Uji manual alur lengkap: ajukan nomor baru, pastikan nomor lama masih dipakai tautan WhatsApp publik, masukkan kode salah lalu benar, dan pastikan nomor berganti serta login tetap berjalan.

## Workflow follow-up

- Arsipkan `add-customer-profile-page` terlebih dahulu karena change ini bergantung pada FR V005 dan delta `profile/account-profile`-nya.
- Arsipkan change ini setelah gate hijau, lalu pastikan delta `profile/account-profile` dan `auth/verification` masuk ke `openspec/specs/`.
