# Spec Delta

## REMOVED Requirements

### Requirement: Tiga peran tetap tersedia dan dapat ditunjuk akun

**Reason**: Peran keempat `super_admin` ditambahkan; batas tepat tiga peran tidak lagi berlaku.

**Migration**: Seeder peran membuat empat baris peran. Akun yang ada tetap menunjuk `role_id` yang sama dan tidak perlu diubah.

## ADDED Requirements

### Requirement: Empat peran tetap tersedia dan dapat ditunjuk akun

Sistem SHALL menyediakan tepat empat baris `roles` bernama `customer`, `pemilik_kost`, `admin`, dan `super_admin`, dibuat oleh seeder peran. Setiap baris `users` SHALL menunjuk tepat satu peran melalui `role_id` yang wajib terisi, dan peran yang masih dirujuk akun SHALL NOT dapat dihapus.

#### Scenario: Seeder peran mengisi keempat peran

- **WHEN** seeder peran dijalankan pada basis data kosong
- **THEN** tabel `roles` berisi empat baris dengan nama `customer`, `pemilik_kost`, `admin`, dan `super_admin`

#### Scenario: Seeder peran aman dijalankan berulang

- **WHEN** seeder peran dijalankan dua kali
- **THEN** jumlah baris `roles` tetap empat tanpa galat duplikasi

#### Scenario: Akun tanpa peran ditolak

- **WHEN** sebuah baris `users` hendak disimpan tanpa `role_id`
- **THEN** basis data menolak penyisipan

#### Scenario: Peran yang masih dipakai tidak dapat dihapus

- **WHEN** sebuah baris `roles` dihapus padahal ada akun yang menunjuknya
- **THEN** basis data menolak penghapusan

## MODIFIED Requirements

### Requirement: Akun menyimpan identitas, kontak, dan status aktif

Setiap akun SHALL menyimpan nama lengkap, email unik, password ter-hash, dan status aktif dengan nilai awal aktif. Nomor WhatsApp SHALL kosong untuk Customer, Admin, dan Super Admin, dan SHALL terisi untuk Pemilik Kost. Setiap akun SHALL boleh menyimpan path foto profil, yang kosong selama pengguna belum mengunggah foto dan SHALL NOT berisi URL. Akun yang dinonaktifkan SHALL tetap tersimpan dan tetap dapat ditunjuk baris lain sebagai pemilik atau penanggung jawab.

#### Scenario: Akun baru aktif secara bawaan

- **WHEN** sebuah akun dibuat tanpa menyebut status aktif
- **THEN** `is_active` bernilai benar

#### Scenario: Akun baru belum memiliki foto profil

- **WHEN** sebuah akun dibuat tanpa menyertakan foto profil
- **THEN** `avatar_path` bernilai kosong dan akun tetap tersimpan

#### Scenario: Dua akun tidak boleh memakai email yang sama

- **WHEN** sebuah akun disimpan dengan email yang sudah dipakai akun lain
- **THEN** basis data menolak penyisipan

#### Scenario: Foto profil disimpan sebagai path

- **WHEN** sebuah akun menyimpan foto profil
- **THEN** `avatar_path` berisi path relatif pada penyimpanan, bukan URL lengkap

#### Scenario: Akun dinonaktifkan tetap tersimpan

- **WHEN** sebuah akun dinonaktifkan
- **THEN** baris akun tetap ada dengan `is_active` bernilai salah dan seluruh baris `kosts` miliknya tetap merujuk akun tersebut

### Requirement: Status terverifikasi ditentukan oleh bukti verifikasi yang terisi

Customer, Admin, dan Super Admin SHALL dianggap terverifikasi ketika `email_verified_at` terisi. Pemilik Kost SHALL dianggap terverifikasi ketika `whatsapp_verified_at` terisi. Kedua kolom SHALL boleh kosong dan SHALL hanya diisi ketika verifikasi yang bersangkutan berhasil.

#### Scenario: Akun baru belum terverifikasi

- **WHEN** sebuah akun dibuat
- **THEN** `email_verified_at` dan `whatsapp_verified_at` bernilai kosong

#### Scenario: Pemilik Kost terverifikasi melalui WhatsApp

- **WHEN** kode OTP untuk sebuah akun Pemilik Kost berhasil dipakai
- **THEN** `whatsapp_verified_at` akun tersebut terisi
