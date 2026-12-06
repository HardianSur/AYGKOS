# Design

## Context

Lihat `proposal.md` untuk motivasi. Kondisi saat ini:

- `OtpService::verify()` langsung mengembalikan `AlreadyVerified` bila `whatsapp_verified_at` terisi, dan menyimpan kode hanya sebagai hash tanpa menukar nomor.
- `OtpService::issue()` mengembalikan `void` dan diam-diam berhenti saat cooldown atau batas kirim per jam belum terlewati.
- `WhatsappVerificationController` memakai `users.whatsapp_number` untuk kirim ulang, dan selalu mengarahkan verifikasi berhasil ke dashboard.
- Login Pemilik Kost menolak akun yang `whatsapp_verified_at`-nya kosong, sehingga nomor lama tidak boleh ditimpa sebelum verifikasi.
- `whatsapp_verifications.target_number` sudah menyimpan nomor tujuan terpisah; tidak ada kolom baru yang diperlukan.

## Goals / Non-Goals

**Goals:**

- Perubahan nomor bersifat dua fase dan tidak pernah mengunci Pemilik Kost dari login.
- Satu halaman OTP dipakai untuk registrasi dan perubahan nomor.
- Nomor lama tetap dipakai tautan WhatsApp publik selama nomor baru belum terverifikasi.

**Non-Goals:**

- Tidak menambah kolom atau tabel baru.
- Tidak mengubah alur verifikasi email Customer.
- Tidak membuat UI OTP kedua di halaman profil.

## Decisions

### 1. Pakai ulang `/verify-whatsapp` dan deteksi nomor tertunda dari baris verifikasi

Halaman verifikasi memakai nomor tujuan baris verifikasi aktif, bukan selalu `users.whatsapp_number`. Nomor tertunda dianggap ada bila akun sudah terverifikasi dan nomor tujuan baris aktif berbeda dari nomor sekarang; akun yang belum terverifikasi memakai nomor tujuan apa pun seperti alur registrasi.

Alternatif yang ditolak: form OTP inline di halaman profil — menggandakan UI kode, state cooldown, dan endpoint.

### 2. `verify()` menukar nomor tujuan, bukan menolak karena sudah terverifikasi

`verify()` hanya mengembalikan `AlreadyVerified` bila akun terverifikasi dan nomor tujuan baris aktif sama dengan nomor sekarang. Saat kode benar, nomor tujuan disalin ke `users.whatsapp_number` dan `whatsapp_verified_at` diperbarui. Sebelum menyimpan, keunikan nomor diperiksa ulang; bila sudah dipakai akun lain, hasil `NumberTaken` dikembalikan tanpa mengubah nomor lama.

Alternatif yang ditolak: menyimpan nomor baru lebih dulu lalu mengosongkan `whatsapp_verified_at` — akun langsung kehilangan akses login.

### 3. `issue()` mengembalikan status pengiriman

`OtpService::issue()` menjadi `bool`: `false` bila cooldown atau batas kirim per jam belum terlewati, `true` bila kode terbit. Pemanggil baru memakai hasilnya untuk menampilkan sisa waktu tunggu, bukan mengklaim kode terkirim. Pemanggil lama (`CreateNewUser`) boleh mengabaikan nilai kembalian.

Alternatif yang ditolak: controller memanggil `canResend()` lalu `issue()` — dua pemeriksaan dengan celah waktu.

### 4. Tujuan kembali disimpan di sesi

Aksi permintaan perubahan menaruh penanda sesi `whatsapp.change`; verifikasi berhasil mengarahkan ke halaman profil bila penanda ada, lalu menghapusnya. Tanpa penanda, verifikasi registrasi tetap kembali ke dashboard. Sesi dipilih daripada query string agar tujuan tidak dapat diubah pengguna.

### 5. Route dan validasi terpisah dari form profil

`POST /settings/profile/whatsapp` memakai middleware `auth`, `verified`, `role:pemilik_kost`, dan `throttle:6,1`. `WhatsappChangeRequest` memakai `App\Support\WhatsappNumber::normalize()`, lalu mewajibkan format `^628[0-9]{7,11}$`, unik dengan `ignore($user->id)`, dan berbeda dari nomor sekarang. Form profil yang ada tidak berubah; perubahan nomor tidak dapat diselipkan lewat `PATCH /settings/profile`.

### 6. Halaman Settings menampilkan keadaan tertunda

Kartu profil menampilkan nomor sekarang beserta status. Tombol "Ubah nomor" membuka form nomor baru. Saat ada nomor tertunda, kartu menampilkan nomor itu sebagai "menunggu verifikasi" beserta tautan ke halaman verifikasi; nomor lama tetap ditampilkan sebagai nomor aktif sampai verifikasi selesai.

## Risks / Trade-offs

- **Nomor baru diambil akun lain saat kode belum diverifikasi** → dicek ulang di `verify()` dan menghasilkan `NumberTaken` tanpa mengubah nomor lama.
- **Pengguna menutup halaman verifikasi dan kembali lagi** → baris verifikasi aktif masih ada, halaman verifikasi tetap menampilkan nomor tertunda, dan kirim ulang memakai nomor itu.
- **Penanda sesi hilang sebelum verifikasi** → verifikasi tetap menukar nomor, hanya tujuan akhirnya dashboard; tidak ada data yang salah.
- **Batas kirim 3 kode per jam** → permintaan perubahan nomor ikut terkena; pengguna melihat sisa waktu tunggu dari `issue()` yang mengembalikan `false`.
- **Nomor Customer tanpa OTP bisa menahan nomor owner** → sudah dicatat di `add-customer-profile-page`; pengecekan ulang di sini memastikan owner tidak pernah menyimpan nomor yang bentrok.

## Migration Plan

Tidak ada migrasi data. Terapkan setelah `add-customer-profile-page` diarsipkan karena FR V005 sudah menyebut perilaku ini. Deploy route, service, controller, dan UI bersama; rollback cukup menghapus route dan UI, baris verifikasi tertunda yang tersisa tidak berbahaya.

## Open Questions

Tidak ada.
