# Spec Delta

## ADDED Requirements

### Requirement: Customer memiliki halaman akun di `/profile`

Halaman `/profile` SHALL menampilkan kartu Profil bagi setiap Customer, serta kartu Keamanan dan kartu Hapus akun bagi Customer terverifikasi, dalam layout publik dengan navigasi Customer, dan SHALL menolak peran lain.

#### Scenario: Customer membuka halaman akun

- **WHEN** akun Customer terverifikasi membuka `/profile`
- **THEN** halaman menampilkan foto profil, nama, email, nomor WhatsApp, formulir ubah password, dan tombol hapus akun

#### Scenario: Peran lain ditolak

- **WHEN** akun Pemilik Kost atau Admin membuka `/profile`
- **THEN** permintaan ditolak dengan status 403 tanpa menampilkan halaman akun Customer

#### Scenario: Tamu dialihkan ke halaman masuk

- **WHEN** pengunjung yang belum masuk membuka `/profile`
- **THEN** pengguna dialihkan ke halaman masuk

#### Scenario: Customer belum terverifikasi dapat memperbaiki email

- **WHEN** akun Customer yang emailnya belum terverifikasi membuka `/profile`
- **THEN** halaman tetap menampilkan kartu Profil beserta email yang dapat diubah, pemberitahuan email belum terverifikasi, dan tautan kirim ulang verifikasi

#### Scenario: Aksi sensitif Customer belum terverifikasi ditolak

- **WHEN** akun Customer yang emailnya belum terverifikasi mengirim permintaan ubah password atau hapus akun
- **THEN** pengguna dialihkan ke halaman verifikasi email tanpa mengubah password atau menghapus akun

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

### Requirement: Customer dapat menyimpan dan mengosongkan nomor WhatsApp

Halaman `/profile` SHALL menyediakan isian nomor WhatsApp opsional bagi Customer, SHALL menyimpan nomor yang sudah dinormalisasi ke awalan `62` setelah format dan keunikan lolos validasi, dan SHALL mengizinkan nomor dikosongkan. Penyimpanan nomor Customer SHALL NOT memakai kode OTP dan SHALL NOT mengisi `whatsapp_verified_at`.

#### Scenario: Customer menyimpan nomor

- **WHEN** Customer mengirim nomor `081234567890` pada formulir profil
- **THEN** `users.whatsapp_number` berisi `6281234567890` dan `whatsapp_verified_at` tetap kosong

#### Scenario: Customer mengosongkan nomor

- **WHEN** Customer mengirim formulir profil dengan kolom nomor WhatsApp kosong
- **THEN** `users.whatsapp_number` menjadi kosong tanpa galat

#### Scenario: Format nomor Customer ditolak

- **WHEN** Customer mengirim nomor yang bukan nomor Indonesia yang sah
- **THEN** permintaan ditolak dengan galat pada kolom nomor WhatsApp dan nomor lama tidak berubah

#### Scenario: Nomor Customer sudah dipakai akun lain

- **WHEN** Customer mengirim nomor yang sudah menjadi `users.whatsapp_number` akun lain
- **THEN** permintaan ditolak dengan galat pada kolom nomor WhatsApp

## REMOVED Requirements

### Requirement: Nomor WhatsApp hanya dapat dibaca pada halaman profil

**Reason**: Customer kini dapat menyimpan dan mengosongkan nomor WhatsApp-nya sendiri, sehingga aturan tanpa isian tidak lagi berlaku untuk semua peran.

**Migration**: Diganti oleh requirement "Nomor WhatsApp Pemilik Kost hanya dapat dibaca pada halaman profil" dan "Customer dapat menyimpan dan mengosongkan nomor WhatsApp".

## ADDED Requirements

### Requirement: Nomor WhatsApp Pemilik Kost hanya dapat dibaca pada halaman profil

Halaman profil SHALL menampilkan nomor WhatsApp Pemilik Kost beserta status verifikasinya tanpa isian yang dapat menyunting nomor tersebut, dan SHALL NOT menampilkan kolom nomor WhatsApp untuk Admin. Perubahan nomor Pemilik Kost SHALL tetap hanya melalui alur verifikasi OTP tersendiri.

#### Scenario: Pemilik Kost melihat nomornya

- **WHEN** Pemilik Kost yang nomornya sudah terverifikasi membuka halaman profil
- **THEN** nomor WhatsApp dan status terverifikasi tampil sebagai teks tanpa isian yang dapat diubah

#### Scenario: Pemilik Kost belum memverifikasi nomor

- **WHEN** Pemilik Kost yang nomornya belum terverifikasi membuka halaman profil
- **THEN** nomor tampil beserta keterangan belum terverifikasi

#### Scenario: Admin tidak melihat kolom nomor

- **WHEN** akun Admin membuka halaman profil
- **THEN** tidak ada kolom maupun teks nomor WhatsApp pada halaman tersebut

#### Scenario: Nomor Pemilik Kost tidak berubah lewat formulir profil

- **WHEN** formulir profil Pemilik Kost atau Admin dikirim dengan menyertakan nilai `whatsapp_number`
- **THEN** nilai itu diabaikan dan `users.whatsapp_number` tidak berubah
