# role-home Specification

## Purpose

Menetapkan isi halaman `/dashboard` menurut peran pengguna selama dashboard per peran belum dibangun, sehingga Customer tidak melihat kerangka dashboard Pemilik Kost dan setiap peran tetap punya tujuan pengarahan setelah masuk yang sama. Customer yang terverifikasi diarahkan ke halaman landing publik di `/`, sedangkan Pemilik Kost dan Admin tetap memakai dashboard aplikasi.

## Requirements

### Requirement: Kendali akses dashboard mengikuti peran

Halaman `/dashboard` SHALL hanya dapat dibuka pengguna yang sudah masuk dan terverifikasi. Tamu SHALL dialihkan ke halaman masuk, pengguna yang bukti verifikasinya belum terpenuhi SHALL dialihkan ke halaman verifikasi, akun Customer terverifikasi SHALL dialihkan ke halaman landing di `/`, akun Pemilik Kost terverifikasi SHALL dialihkan ke `/owner/dashboard`, dan akun Admin serta Super Admin terverifikasi SHALL dialihkan ke `/admin/dashboard`.

#### Scenario: Tamu membuka dashboard

- **WHEN** pengunjung yang belum masuk membuka `/dashboard`
- **THEN** pengguna dialihkan ke halaman masuk

#### Scenario: Pengguna terverifikasi membuka dashboard

- **WHEN** pengguna yang sudah masuk dan terverifikasi membuka `/dashboard`
- **THEN** permintaan dijawab dengan pengalihan atau konten sesuai perannya tanpa galat

#### Scenario: Customer dialihkan ke halaman landing

- **WHEN** akun Customer yang terverifikasi membuka `/dashboard`
- **THEN** pengguna dialihkan ke `/` dan halaman landing ditampilkan

#### Scenario: Pemilik Kost dialihkan ke dashboard Pemilik Kost

- **WHEN** akun Pemilik Kost yang terverifikasi membuka `/dashboard`
- **THEN** pengguna dialihkan ke `/owner/dashboard`

#### Scenario: Admin dialihkan ke dashboard Admin

- **WHEN** akun Admin yang terverifikasi membuka `/dashboard`
- **THEN** pengguna dialihkan ke `/admin/dashboard`

#### Scenario: Super Admin dialihkan ke dashboard Admin

- **WHEN** akun Super Admin yang terverifikasi membuka `/dashboard`
- **THEN** pengguna dialihkan ke `/admin/dashboard`

### Requirement: Pemilik Kost dan Admin tetap melihat dashboard aplikasi

Sistem SHALL menyediakan `/owner/dashboard` untuk Pemilik Kost dan `/admin/dashboard` untuk Admin serta Super Admin, masing-masing hanya dapat dibuka peran tersebut dengan status terverifikasi. Kedua halaman SHALL tersedia sebagai kerangka yang dapat dirender tanpa galat, dan `/dashboard` SHALL NOT lagi menampilkan satu kerangka dashboard yang sama untuk kedua peran.

#### Scenario: Pemilik Kost membuka dashboard

- **WHEN** akun Pemilik Kost yang terverifikasi membuka `/owner/dashboard`
- **THEN** kerangka dashboard Pemilik Kost ditampilkan tanpa galat

#### Scenario: Admin membuka dashboard

- **WHEN** akun Admin yang terverifikasi membuka `/admin/dashboard`
- **THEN** kerangka dashboard Admin ditampilkan tanpa galat

#### Scenario: Super Admin membuka dashboard Admin

- **WHEN** akun Super Admin yang terverifikasi membuka `/admin/dashboard`
- **THEN** kerangka dashboard Admin ditampilkan tanpa galat

#### Scenario: Peran lain ditolak di dashboard per peran

- **WHEN** akun dengan peran yang tidak sesuai membuka `/owner/dashboard` atau `/admin/dashboard`
- **THEN** permintaan ditolak dengan status 403

### Requirement: Pengarahan setelah masuk tetap menuju dashboard untuk semua peran

Sistem SHALL mengarahkan setiap peran yang berhasil masuk ke `/dashboard`, lalu `/dashboard` mengarahkan Pemilik Kost ke `/owner/dashboard` serta Admin dan Super Admin ke `/admin/dashboard`. Perbedaan tujuan akhir antar peran SHALL ditentukan oleh pengalihan itu, bukan oleh tujuan pengarahan awal yang berbeda.

#### Scenario: Customer, Pemilik Kost, Admin, dan Super Admin masuk berhasil

- **WHEN** salah satu dari keempat peran berhasil masuk tanpa tujuan awal yang tertunda
- **THEN** pengguna diarahkan ke `/dashboard`, lalu menerima pengalihan atau konten sesuai perannya

#### Scenario: Pemilik Kost berakhir di dashboard sendiri

- **WHEN** akun Pemilik Kost berhasil masuk tanpa tujuan awal yang tertunda
- **THEN** tujuan akhirnya adalah `/owner/dashboard`

#### Scenario: Admin berakhir di dashboard Admin

- **WHEN** akun Admin berhasil masuk tanpa tujuan awal yang tertunda
- **THEN** tujuan akhirnya adalah `/admin/dashboard`

#### Scenario: Super Admin berakhir di dashboard Admin

- **WHEN** akun Super Admin berhasil masuk tanpa tujuan awal yang tertunda
- **THEN** tujuan akhirnya adalah `/admin/dashboard`

### Requirement: Admin memiliki halaman dashboard di area Admin

Sistem SHALL menyediakan halaman `/admin/dashboard` yang hanya dapat dibuka Admin dan Super Admin terverifikasi. Halaman itu SHALL NOT menampilkan dashboard Pemilik Kost dan SHALL menjadi tempat dashboard Admin dibangun pada change terpisah.

#### Scenario: Admin membuka dashboard Admin

- **WHEN** akun Admin terverifikasi membuka `/admin/dashboard`
- **THEN** kerangka dashboard Admin ditampilkan, bukan dashboard Pemilik Kost

#### Scenario: Super Admin membuka dashboard Admin

- **WHEN** akun Super Admin terverifikasi membuka `/admin/dashboard`
- **THEN** kerangka dashboard Admin ditampilkan, bukan dashboard Pemilik Kost

#### Scenario: Peran lain ditolak di area Admin

- **WHEN** akun Customer atau Pemilik Kost membuka `/admin/dashboard`
- **THEN** permintaan ditolak dengan status 403

### Requirement: Navigasi menampilkan menu sesuai peran

Sidebar SHALL menampilkan menu Dashboard yang menunjuk halaman dashboard sesuai peran: `/owner/dashboard` untuk Pemilik Kost dan `/admin/dashboard` untuk Admin serta Super Admin. Sidebar SHALL tetap menampilkan menu yang sudah ada untuk peran lain dan SHALL NOT menampilkan menu area Admin kepada pengguna yang bukan Admin maupun Super Admin.

#### Scenario: Admin melihat menu Admin

- **WHEN** akun Admin membuka halaman aplikasi
- **THEN** sidebar memuat menu menuju `/admin/dashboard`

#### Scenario: Super Admin melihat menu Admin

- **WHEN** akun Super Admin membuka halaman aplikasi
- **THEN** sidebar memuat menu menuju `/admin/dashboard`

#### Scenario: Pemilik Kost tidak melihat menu Admin

- **WHEN** akun Pemilik Kost membuka halaman aplikasi
- **THEN** sidebar tidak memuat menu menuju `/admin/dashboard`

#### Scenario: Pemilik Kost melihat menu dashboard sendiri

- **WHEN** akun Pemilik Kost membuka halaman aplikasi
- **THEN** menu Dashboard pada sidebar menuju `/owner/dashboard`
