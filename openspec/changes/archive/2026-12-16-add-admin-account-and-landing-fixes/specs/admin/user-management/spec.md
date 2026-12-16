# Spec Delta

## ADDED Requirements

### Requirement: Super Admin membuat akun Admin

Sistem SHALL memungkinkan Super Admin membuat akun baru ber-peran `admin` dari halaman Pengguna melalui tombol "Tambah Admin" dan formulir nama, email, kata sandi, serta konfirmasi kata sandi. Peran hasil SHALL selalu `admin` dan tidak dapat dipilih dari formulir. Akun baru SHALL langsung terverifikasi email dan berstatus aktif. Admin biasa SHALL NOT dapat membuat akun.

#### Scenario: Super Admin membuat akun Admin berhasil

- **WHEN** Super Admin mengirim formulir dengan nama, email unik, kata sandi yang memenuhi aturan kekuatan, dan konfirmasi yang sama
- **THEN** akun dibuat dengan peran `admin`, `email_verified_at` terisi, berstatus aktif, dan dapat login segera tanpa langkah verifikasi

#### Scenario: Tombol Tambah Admin hanya untuk Super Admin

- **WHEN** Admin biasa membuka halaman Pengguna
- **THEN** tombol "Tambah Admin" tidak ditampilkan

#### Scenario: Admin biasa membuat akun ditolak

- **WHEN** Admin biasa mengirim permintaan pembuatan akun Admin langsung ke server
- **THEN** permintaan ditolak (403), tidak ada akun yang dibuat, dan daftar pengguna tidak berubah

#### Scenario: Nilai peran dari klien tidak mengubah peran hasil

- **WHEN** Super Admin mengirim permintaan yang membawa nilai peran selain `admin`
- **THEN** akun yang dibuat tetap ber-peran `admin` dan tidak ada akun Super Admin yang tercipta

#### Scenario: Email tidak valid atau sudah terdaftar

- **WHEN** Super Admin mengirim email berformat salah atau email milik akun lain
- **THEN** tidak ada akun yang dibuat dan pesan galat tampil pada kolom email

#### Scenario: Kata sandi tidak cocok atau lemah

- **WHEN** konfirmasi berbeda dari kata sandi, atau kata sandi melanggar aturan kekuatan kata sandi
- **THEN** tidak ada akun yang dibuat dan pesan galat tampil pada kolom yang bersangkutan

#### Scenario: Pelaku di luar Admin dan Super Admin ditolak

- **WHEN** Customer, Pemilik Kost, atau tamu mengirim permintaan pembuatan akun Admin
- **THEN** permintaan ditolak sesuai aturan akses halaman Pengguna dan tidak ada akun yang dibuat
