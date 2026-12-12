# account-profile Specification

## Purpose

Mengatur halaman profil akun: data yang dapat dilihat dan diubah pemiliknya sendiri, unggahan foto profil beserta pembatasannya, dan penyajian nomor WhatsApp yang hanya dapat dibaca tanpa mengubah cara verifikasinya.

## Requirements

### Requirement: Profil menampilkan dan mengubah nama serta email

Halaman profil SHALL menampilkan nama lengkap dan email akun yang sedang masuk, dan SHALL menyimpan perubahan keduanya setelah validasi berhasil. Mengubah email SHALL membatalkan bukti verifikasi email sebelumnya.

#### Scenario: Profil ditampilkan

- **WHEN** pengguna yang sudah masuk membuka halaman profil
- **THEN** halaman menampilkan nama lengkap, email, dan foto profil akun tersebut

#### Scenario: Nama dan email disimpan

- **WHEN** pengguna mengirim nama dan email yang sah pada formulir profil
- **THEN** perubahan tersimpan dan pengguna kembali ke halaman profil dengan pemberitahuan berhasil

#### Scenario: Email diubah membatalkan verifikasi email

- **WHEN** pengguna mengubah emailnya menjadi alamat lain lalu menyimpan
- **THEN** `email_verified_at` akun tersebut menjadi kosong

#### Scenario: Nama kosong ditolak

- **WHEN** formulir dikirim dengan nama kosong
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom nama tanpa menyimpan perubahan

### Requirement: Foto profil diunggah dengan batasan jenis dan ukuran

Formulir profil SHALL menerima satu berkas foto profil bertipe `jpg`, `jpeg`, `png`, atau `webp` berukuran paling besar 3 MB, dan SHALL menolak berkas di luar batasan itu dengan pesan galat pada kolom foto tanpa menyimpan berkas.

#### Scenario: Foto sah diterima

- **WHEN** pengguna mengunggah berkas `image/jpeg` berukuran 1 MB pada formulir profil
- **THEN** foto tersimpan dan tampil sebagai foto profil pengguna tersebut

#### Scenario: Foto melebihi batas ukuran

- **WHEN** pengguna mengunggah berkas gambar berukuran 4 MB
- **THEN** unggahan ditolak dengan pesan galat pada kolom foto dan tidak ada berkas tersimpan

#### Scenario: Foto bertipe tidak diizinkan

- **WHEN** pengguna mengunggah berkas PDF atau GIF pada kolom foto profil
- **THEN** unggahan ditolak dengan pesan galat pada kolom foto

#### Scenario: Formulir tanpa foto tetap sah

- **WHEN** pengguna menyimpan formulir profil tanpa memilih berkas foto
- **THEN** perubahan nama dan email tetap tersimpan dan foto profil yang sudah ada tidak berubah

### Requirement: Foto profil disimpan sebagai WebP berukuran tetap

Setiap foto profil yang diterima SHALL dikonversi menjadi WebP dengan sisi 400×400 piksel, dipotong dari bagian tengah, dan mengikuti orientasi yang tercatat pada metadata EXIF berkas asal sebelum disimpan. Berkas asal SHALL NOT disimpan.

#### Scenario: Foto ponsel berorientasi tegak

- **WHEN** pengguna mengunggah foto potret yang orientasinya ditandai pada metadata EXIF
- **THEN** foto tersimpan dalam orientasi tegak, bukan miring

#### Scenario: Foto bukan persegi dipotong tengah

- **WHEN** pengguna mengunggah gambar berukuran 1200×800
- **THEN** foto tersimpan berukuran 400×400 dengan bagian tengah gambar dipertahankan

#### Scenario: Hasil konversi berformat WebP

- **WHEN** pengguna mengunggah berkas PNG dan foto berhasil disimpan
- **THEN** berkas tersimpan berekstensi `.webp` dengan tipe `image/webp`

### Requirement: Penggantian dan penghapusan foto profil

Sistem SHALL menghapus berkas foto lama setelah berkas foto baru berhasil tersimpan, SHALL menghapus berkas foto ketika akun dihapus, dan SHALL NOT menghapus berkas apa pun bila penyimpanan foto baru gagal.

#### Scenario: Foto diganti

- **WHEN** pengguna yang sudah punya foto mengunggah foto pengganti yang sah
- **THEN** foto baru tersimpan, path pada akun diperbarui, dan berkas foto lama tidak lagi ada di penyimpanan

#### Scenario: Penyimpanan foto baru gagal

- **WHEN** penulisan berkas foto baru gagal
- **THEN** permintaan gagal dengan pesan galat dan foto lama tetap tersimpan serta tetap tampil

#### Scenario: Akun dihapus

- **WHEN** pengguna menghapus akunnya sendiri
- **THEN** berkas foto profilnya turut terhapus dari penyimpanan

### Requirement: Foto profil tampil sebagai lingkaran dengan cadangan inisial

Foto profil SHALL ditampilkan berbentuk lingkaran pada halaman profil, header aplikasi, dan menu pengguna. Akun yang belum memiliki foto SHALL menampilkan inisial nama sebagai gantinya.

#### Scenario: Akun memiliki foto

- **WHEN** pengguna berfoto membuka header aplikasi
- **THEN** foto profilnya tampil berbentuk lingkaran

#### Scenario: Akun belum memiliki foto

- **WHEN** pengguna tanpa foto membuka menu pengguna
- **THEN** inisial nama pengguna tampil pada lingkaran yang sama

#### Scenario: Foto gagal dimuat

- **WHEN** berkas foto profil tidak dapat dimuat peramban
- **THEN** inisial nama tampil menggantikan gambar yang gagal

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
