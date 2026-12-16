# user-management Specification

## Purpose

Menyediakan satu halaman bagi Admin dan Super Admin untuk menelusuri akun terdaftar, menyaringnya menurut peran dan status, serta mengaktifkan atau menonaktifkan akun sesuai kewenangan masing-masing.

## Requirements

### Requirement: Daftar pengguna dapat disaring, dicari, dan dipaginasi

Sistem SHALL menampilkan akun dengan kolom nama, email, peran, status aktif, dan aksi, diurutkan terbaru lebih dahulu. Filter peran dan status, pencarian nama atau email, serta nomor halaman SHALL dibaca dari query string sehingga keadaan daftar dapat dibuka ulang dari tautan. Setiap perubahan filter atau pencarian SHALL mengembalikan daftar ke halaman pertama.

#### Scenario: Membuka daftar tanpa filter

- **WHEN** Admin membuka halaman pengguna tanpa query string
- **THEN** halaman pertama ditampilkan dengan filter peran dan status bernilai semua

#### Scenario: Menyaring menurut peran

- **WHEN** Admin memilih peran `pemilik_kost`
- **THEN** hanya akun Pemilik Kost yang ditampilkan dan pilihan filter tetap terlihat

#### Scenario: Menyaring menurut status

- **WHEN** Admin memilih status `nonaktif`
- **THEN** hanya akun yang tidak aktif yang ditampilkan

#### Scenario: Mencari nama atau email

- **WHEN** Admin mengetik sebagian nama atau email lalu menerapkan pencarian
- **THEN** hanya akun yang cocok yang ditampilkan

#### Scenario: Filter dan pencarian digabung

- **WHEN** Admin memilih peran dan status lalu mengisi pencarian
- **THEN** hasil memenuhi ketiga syarat sekaligus

#### Scenario: Pindah halaman

- **WHEN** hasil melebihi satu halaman dan Admin membuka halaman berikutnya
- **THEN** filter, pencarian, dan nomor halaman tetap terbawa pada alamat halaman

#### Scenario: Tidak ada hasil

- **WHEN** filter atau pencarian tidak menemukan akun
- **THEN** halaman menampilkan keterangan kosong dan cara menghapus filter

### Requirement: Admin mengubah status akun Customer dan Pemilik Kost

Admin SHALL dapat menonaktifkan dan mengaktifkan kembali akun Customer dan Pemilik Kost dari baris daftar. Setiap perubahan status SHALL meminta konfirmasi yang menyebut nama akun, dan untuk Pemilik Kost menyebut pula bahwa kost miliknya hilang dari tampilan publik.

#### Scenario: Menonaktifkan akun Customer

- **WHEN** Admin mengonfirmasi penonaktifan seorang Customer
- **THEN** akun tersebut berstatus nonaktif dan tombol barisnya berubah menjadi aktifkan

#### Scenario: Mengaktifkan kembali akun

- **WHEN** Admin mengonfirmasi pengaktifan akun yang nonaktif
- **THEN** akun tersebut berstatus aktif kembali

#### Scenario: Konfirmasi penonaktifan Pemilik Kost menyebut dampak publik

- **WHEN** Admin membuka konfirmasi penonaktifan akun Pemilik Kost
- **THEN** dialog menyatakan bahwa seluruh kost miliknya tidak tampil kepada publik

### Requirement: Super Admin mengubah status akun Admin

Super Admin SHALL dapat menonaktifkan dan mengaktifkan kembali akun Admin. Admin biasa SHALL NOT dapat mengubah status akun Admin atau Super Admin mana pun, dan tombol aksinya ditampilkan tidak aktif beserta alasan.

#### Scenario: Super Admin menonaktifkan Admin

- **WHEN** Super Admin mengonfirmasi penonaktifan akun Admin
- **THEN** akun Admin tersebut berstatus nonaktif

#### Scenario: Admin tidak dapat menonaktifkan Admin

- **WHEN** Admin mencoba menonaktifkan akun Admin lain
- **THEN** permintaan ditolak dan status akun sasaran tidak berubah

#### Scenario: Tombol aksi Admin dinonaktifkan pada baris Admin

- **WHEN** Admin melihat baris akun Admin atau Super Admin
- **THEN** tombol aksinya tidak aktif dan alasannya terbaca

### Requirement: Perubahan status akun sendiri dan sesama Super Admin ditolak

Sistem SHALL menolak perubahan status terhadap akun yang sedang dipakai, baik aktif maupun nonaktif, dan SHALL menolak perubahan status terhadap akun Super Admin mana pun. Penolakan SHALL memakai pesan galat yang terlihat pengguna tanpa mengubah data.

#### Scenario: Menonaktifkan diri sendiri ditolak

- **WHEN** Admin atau Super Admin mencoba mengubah status akunnya sendiri
- **THEN** permintaan ditolak dan akun tetap seperti semula

#### Scenario: Super Admin tidak dapat menonaktifkan Super Admin lain

- **WHEN** seorang Super Admin mencoba menonaktifkan akun Super Admin lain
- **THEN** permintaan ditolak dan kedua akun tetap aktif

#### Scenario: Hanya Admin yang boleh membuka halaman

- **WHEN** Customer, Pemilik Kost, atau tamu membuka halaman pengguna
- **THEN** permintaan ditolak atau dialihkan sesuai aturan akses per peran yang berlaku

### Requirement: Akun nonaktif kehilangan akses dan visibilitas publik

Akun yang dinonaktifkan SHALL tetap tersimpan beserta seluruh data terkait, SHALL ditolak saat login berikutnya, dan SHALL NOT menampilkan kost miliknya kepada publik selama nonaktif. Pengaktifan kembali SHALL memulihkan kemampuan login dan visibilitas kost tanpa membuat ulang data.

#### Scenario: Login akun nonaktif ditolak

- **WHEN** akun nonaktif mencoba login dengan kredensial yang benar
- **THEN** login ditolak dengan pesan akun nonaktif

#### Scenario: Kost pemilik nonaktif hilang dari publik

- **WHEN** akun Pemilik Kost nonaktif lalu katalog publik dibuka
- **THEN** seluruh kost miliknya tidak muncul pada katalog maupun pencarian

#### Scenario: Data tetap utuh saat nonaktif

- **WHEN** sebuah akun dinonaktifkan
- **THEN** baris akun, kost, dan data terkait tetap ada di basis data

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
