# Spec Delta

## ADDED Requirements

### Requirement: Customer memiliki halaman akun di `/profile`

Halaman `/profile` SHALL menampilkan kartu Profil, kartu Keamanan, dan kartu Hapus akun bagi Customer terverifikasi dalam layout publik dengan navigasi Customer, dan SHALL menolak peran lain.

#### Scenario: Customer membuka halaman akun

- **WHEN** akun Customer terverifikasi membuka `/profile`
- **THEN** halaman menampilkan foto profil, nama, email, formulir ubah password, dan tombol hapus akun

#### Scenario: Peran lain ditolak

- **WHEN** akun Pemilik Kost atau Admin membuka `/profile`
- **THEN** permintaan ditolak dengan status 403 tanpa menampilkan halaman akun Customer

#### Scenario: Tamu dialihkan ke halaman masuk

- **WHEN** pengunjung yang belum masuk membuka `/profile`
- **THEN** pengguna dialihkan ke halaman masuk

#### Scenario: Customer belum terverifikasi dialihkan

- **WHEN** akun Customer yang emailnya belum terverifikasi membuka `/profile`
- **THEN** pengguna dialihkan ke halaman verifikasi email

### Requirement: Navigasi publik menampilkan tautan Profil untuk Customer

Dropdown pengguna pada navigasi publik SHALL memuat tautan "Profil" menuju `/profile` hanya untuk akun Customer, dan SHALL NOT menampilkannya untuk Pemilik Kost atau Admin.

#### Scenario: Customer melihat tautan Profil

- **WHEN** akun Customer membuka menu pengguna pada navigasi publik
- **THEN** menu memuat tautan "Profil" yang menuju `/profile`

#### Scenario: Pemilik Kost tidak melihat tautan Profil

- **WHEN** akun Pemilik Kost atau Admin membuka menu pengguna pada navigasi publik
- **THEN** menu tidak memuat tautan menuju `/profile`

### Requirement: Halaman Settings dialihkan untuk Customer

Permintaan Customer ke route `/settings/*` SHALL dialihkan ke `/profile`, sementara Pemilik Kost dan Admin SHALL tetap menerima halaman Settings seperti sebelumnya.

#### Scenario: Customer membuka halaman Settings

- **WHEN** akun Customer membuka `/settings/profile`, `/settings/security`, atau `/settings/appearance`
- **THEN** pengguna dialihkan ke `/profile` dan halaman akun Customer ditampilkan

#### Scenario: Pemilik Kost tetap memakai Settings

- **WHEN** akun Pemilik Kost membuka `/settings/profile`
- **THEN** halaman profil Settings ditampilkan tanpa pengalihan

### Requirement: Password diubah dari halaman akun Customer

Formulir ubah password pada `/profile` SHALL meminta password lama, password baru, dan konfirmasi password, SHALL menyimpan password baru setelah password lama terverifikasi dan aturan kekuatan password terpenuhi, dan SHALL kembali ke `/profile` dengan pemberitahuan berhasil.

#### Scenario: Password berhasil diubah

- **WHEN** Customer mengirim password lama yang benar serta password baru dan konfirmasi yang sah
- **THEN** password akun diperbarui dan pengguna kembali ke `/profile` dengan pemberitahuan berhasil

#### Scenario: Password lama salah

- **WHEN** Customer mengirim password lama yang salah
- **THEN** permintaan ditolak dengan galat pada kolom password lama dan password akun tidak berubah

#### Scenario: Konfirmasi tidak cocok

- **WHEN** Customer mengirim password baru dan konfirmasi yang berbeda
- **THEN** permintaan ditolak dengan galat pada kolom konfirmasi dan password akun tidak berubah

### Requirement: Akun dihapus dari halaman akun Customer

Kartu Hapus akun pada `/profile` SHALL meminta password akun, SHALL menghapus akun beserta foto profilnya setelah password terverifikasi, dan SHALL mengakhiri sesi pengguna.

#### Scenario: Customer menghapus akun

- **WHEN** Customer mengonfirmasi penghapusan dengan password yang benar
- **THEN** akun dan foto profilnya terhapus, sesi berakhir, dan pengguna diarahkan ke halaman utama

#### Scenario: Password penghapusan salah

- **WHEN** Customer mengonfirmasi penghapusan dengan password yang salah
- **THEN** permintaan ditolak dengan galat dan akun tetap ada

#### Scenario: Penghapusan dibatalkan

- **WHEN** Customer menutup dialog konfirmasi tanpa mengirim formulir
- **THEN** akun dan sesi tidak berubah
