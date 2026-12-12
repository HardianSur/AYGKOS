# Spec Delta

## ADDED Requirements

### Requirement: Pemilik Kost mengubah nomor WhatsApp melalui verifikasi OTP

Halaman profil Settings SHALL menyediakan aksi "Ubah nomor" bagi Pemilik Kost yang membuka formulir nomor baru, dan SHALL menampilkan nomor itu sebagai menunggu verifikasi tanpa mengganti nomor lama. Nomor baru SHALL menjadi `users.whatsapp_number` hanya setelah kode OTP-nya diverifikasi berhasil.

#### Scenario: Nomor baru diajukan

- **WHEN** Pemilik Kost terverifikasi mengirim nomor baru yang sah dan belum dipakai akun lain
- **THEN** kode OTP dikirim ke nomor baru, halaman profil menandai nomor itu menunggu verifikasi, dan nomor lama tetap menjadi `users.whatsapp_number`

#### Scenario: Nomor baru sama dengan nomor sekarang

- **WHEN** Pemilik Kost mengirim nomor yang sama dengan nomor WhatsApp-nya sekarang
- **THEN** permintaan ditolak dengan galat pada kolom nomor baru dan tidak ada kode OTP yang diterbitkan

#### Scenario: Nomor baru sudah dipakai akun lain

- **WHEN** Pemilik Kost mengirim nomor yang sudah menjadi nomor WhatsApp akun lain
- **THEN** permintaan ditolak dengan galat pada kolom nomor baru dan nomor lama tidak berubah

#### Scenario: Perubahan nomor tertunda ditinggalkan

- **WHEN** Pemilik Kost membiarkan nomor baru tanpa menyelesaikan verifikasi
- **THEN** nomor lama tetap terverifikasi, tetap dipakai tautan WhatsApp publik, dan akun tetap dapat masuk

#### Scenario: Perubahan nomor berhasil

- **WHEN** Pemilik Kost memasukkan kode OTP yang benar untuk nomor baru
- **THEN** `users.whatsapp_number` berganti ke nomor baru, `whatsapp_verified_at` diperbarui, dan pengguna kembali ke halaman profil dengan pemberitahuan berhasil

#### Scenario: Kode perubahan nomor ditolak

- **WHEN** kode OTP untuk nomor baru salah atau sudah kedaluwarsa
- **THEN** nomor lama tetap tersimpan dan terverifikasi, dan pengguna menerima pesan galat pada halaman verifikasi
