# Spec Delta

## ADDED Requirements

### Requirement: Perubahan nomor WhatsApp memakai kode OTP tersendiri

Sistem SHALL menerbitkan kode OTP untuk nomor WhatsApp baru saat Pemilik Kost terverifikasi mengajukan perubahan, memakai nomor tujuan pada baris `whatsapp_verifications` tanpa mengubah nomor lama, dan SHALL menukar `users.whatsapp_number` hanya setelah kode itu diverifikasi berhasil.

#### Scenario: Pengajuan perubahan menerbitkan kode ke nomor baru

- **WHEN** Pemilik Kost terverifikasi mengajukan nomor WhatsApp baru
- **THEN** baris verifikasi baru memuat nomor tujuan baru dan `users.whatsapp_number` serta `whatsapp_verified_at` lama tidak berubah

#### Scenario: Verifikasi nomor baru berhasil

- **WHEN** Pemilik Kost memasukkan kode yang benar untuk nomor tujuan baru sebelum kedaluwarsa dan batas percobaan terlampaui
- **THEN** kode ditandai terpakai, `users.whatsapp_number` berganti ke nomor tujuan, dan `whatsapp_verified_at` diperbarui

#### Scenario: Nomor tujuan dipakai akun lain saat verifikasi

- **WHEN** nomor tujuan baru sudah menjadi `users.whatsapp_number` akun lain sebelum kode diverifikasi
- **THEN** verifikasi ditolak, nomor lama tetap tersimpan dan terverifikasi, dan pengguna menerima galat bahwa nomor sudah dipakai

#### Scenario: Kirim ulang memakai nomor tertunda

- **WHEN** Pemilik Kost meminta kirim ulang kode untuk perubahan nomor
- **THEN** kode baru dikirim ke nomor tujuan tertunda, bukan ke nomor lama

#### Scenario: Kirim ulang perubahan nomor terlalu cepat

- **WHEN** Pemilik Kost meminta kirim ulang sebelum jeda minimum terlewati
- **THEN** permintaan ditolak dan sisa waktu tunggu ditampilkan tanpa menerbitkan kode baru

#### Scenario: Verifikasi registrasi tidak berubah

- **WHEN** Pemilik Kost yang baru mendaftar memverifikasi kode untuk nomor terdaftarnya
- **THEN** alur tetap menandai akun terverifikasi dan mengarahkan ke dashboard seperti sebelumnya
