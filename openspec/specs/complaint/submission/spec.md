# complaint/submission Specification

## Purpose

Mengatur pengajuan aduan oleh Customer dan Pemilik Kost, lampiran privat yang opsional, serta riwayat dan detail aduan milik sendiri.

## Requirements

### Requirement: Pengajuan aduan hanya untuk Customer dan Pemilik Kost yang aktif

Sistem SHALL mengizinkan Customer dan Pemilik Kost yang aktif dan sudah terverifikasi membuka halaman pengajuan aduan. Guest SHALL diarahkan ke halaman masuk, dan Admin SHALL ditolak dengan status 403.

#### Scenario: Customer membuka formulir aduan

- **WHEN** Customer aktif dan terverifikasi membuka `/complaints/create`
- **THEN** formulir aduan ditampilkan

#### Scenario: Pemilik Kost membuka formulir aduan

- **WHEN** Pemilik Kost aktif dan terverifikasi membuka `/complaints/create`
- **THEN** formulir aduan ditampilkan

#### Scenario: Admin ditolak

- **WHEN** Admin membuka `/complaints/create`
- **THEN** permintaan dijawab dengan status 403

#### Scenario: Guest diarahkan masuk

- **WHEN** Guest membuka `/complaints/create`
- **THEN** Guest diarahkan ke halaman masuk

### Requirement: Formulir aduan meminta kategori, judul, dan deskripsi

Sistem SHALL mewajibkan kategori bernilai salah satu dari `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, atau `lainnya`, judul paling panjang 255 karakter, dan deskripsi paling panjang 5000 karakter. Masukan yang tidak sah SHALL ditolak dengan pesan pada kolom terkait.

#### Scenario: Kategori di luar daftar ditolak

- **WHEN** formulir dikirim dengan kategori `kendala_teknis`
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom kategori

#### Scenario: Judul kosong ditolak

- **WHEN** formulir dikirim tanpa judul
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom judul

#### Scenario: Deskripsi melebihi batas ditolak

- **WHEN** formulir dikirim dengan deskripsi lebih dari 5000 karakter
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom deskripsi

### Requirement: Kost terkait wajib hanya untuk kategori laporan_kost

Sistem SHALL mewajibkan `kost_id` ketika kategori `laporan_kost`, dan SHALL mengabaikan `kost_id` menjadi kosong untuk kategori lain. Kost yang dipilih SHALL berasal dari katalog publik, yaitu kost disetujui, aktif, dan milik Pemilik Kost aktif. Bila kategori `laporan_kost` juga menyertakan `room_type_id`, tipe kamar tersebut SHALL milik kost yang dipilih.

#### Scenario: Laporan kost tanpa kost ditolak

- **WHEN** formulir berkategori `laporan_kost` dikirim tanpa memilih kost
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom kost

#### Scenario: Kost di luar katalog publik ditolak

- **WHEN** formulir berkategori `laporan_kost` mengirim kost yang belum disetujui atau nonaktif
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom kost

#### Scenario: Kategori lain tidak merujuk kost

- **WHEN** formulir berkategori `kendala_sistem` dikirim dengan `kost_id`
- **THEN** aduan tersimpan dengan `kost_id` kosong

### Requirement: Lampiran aduan opsional dengan batas tiga berkas

Sistem SHALL menerima nol sampai tiga lampiran berformat JPG, JPEG, PNG, atau PDF berukuran paling besar 5 MB per berkas. Lampiran SHALL disimpan pada disk privat dan dihubungkan ke aduan yang baru dibuat.

#### Scenario: Aduan tanpa lampiran diterima

- **WHEN** formulir aduan dikirim tanpa berkas lampiran
- **THEN** aduan tetap tersimpan

#### Scenario: Tiga lampiran diterima

- **WHEN** formulir aduan dikirim dengan tiga berkas yang memenuhi format dan ukuran
- **THEN** aduan dan ketiga baris lampiran tersimpan

#### Scenario: Lampiran keempat ditolak

- **WHEN** formulir aduan dikirim dengan empat berkas
- **THEN** permintaan ditolak dan tidak ada aduan yang tersimpan

#### Scenario: Berkas melebihi 5 MB ditolak

- **WHEN** formulir aduan dikirim dengan satu berkas berukuran lebih dari 5 MB
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom lampiran

#### Scenario: Format berkas tidak diizinkan ditolak

- **WHEN** formulir aduan dikirim dengan berkas berekstensi DOCX
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom lampiran

### Requirement: Lampiran aduan hanya dapat dibuka lewat tautan bertanda tangan

Lampiran aduan SHALL disajikan melalui tautan bertanda tangan berumur 10 menit dan SHALL NOT dapat diakses tanpa tanda tangan yang sah. Tautan SHALL hanya diberikan pada halaman yang boleh dibuka pengadu atau Admin.

#### Scenario: Pengadu membuka lampirannya

- **WHEN** pengadu membuka tautan bertanda tangan lampiran aduannya
- **THEN** berkas ditampilkan

#### Scenario: Akses tanpa tanda tangan ditolak

- **WHEN** pengguna membuka path lampiran aduan tanpa tanda tangan yang sah
- **THEN** permintaan dijawab dengan status 403

### Requirement: Aduan baru berstatus baru dan dimiliki pengaju

Sistem SHALL menetapkan `user_id` dari pengguna yang sedang masuk dan status awal `baru`, tanpa mempercayai nilai `user_id` atau `status` dari masukan klien. Kategori dan isi aduan SHALL tersimpan sesuai masukan yang tervalidasi.

#### Scenario: Status awal selalu baru

- **WHEN** pengguna mengirim formulir dengan menyertakan `status=selesai`
- **THEN** aduan tersimpan dengan status `baru`

#### Scenario: Pemilik aduan mengikuti pengguna yang masuk

- **WHEN** pengguna mengirim formulir dengan menyertakan `user_id` pengguna lain
- **THEN** aduan tersimpan atas nama pengguna yang sedang masuk

### Requirement: Penyimpanan aduan dan lampiran bersifat atomik

Penulisan aduan dan seluruh lampirannya SHALL terjadi sebagai satu kesatuan. Bila penulisan basis data atau penyimpanan berkas gagal, SHALL NOT ada baris aduan, baris lampiran, atau berkas tersisa.

#### Scenario: Kegagalan menyimpan lampiran membatalkan aduan

- **WHEN** penyimpanan salah satu lampiran gagal setelah baris aduan ditulis
- **THEN** baris aduan dibatalkan dan tidak ada berkas lampiran yang tersisa

#### Scenario: Kegagalan menulis aduan tidak menyisakan berkas

- **WHEN** penulisan baris aduan gagal setelah berkas diunggah
- **THEN** berkas yang sudah ditulis dihapus

### Requirement: Riwayat aduan hanya menampilkan aduan milik pengguna

Halaman `/complaints` SHALL menampilkan aduan milik pengguna yang sedang masuk saja, terurut dari yang terbaru, dibagi sepuluh baris per halaman, beserta status `Baru`, `Diproses`, atau `Selesai`. Aduan milik pengguna lain SHALL NOT tampil, dan membuka detailnya SHALL ditolak dengan status 403.

#### Scenario: Riwayat berisi aduan sendiri

- **WHEN** pengguna membuka `/complaints` dan memiliki dua aduan
- **THEN** halaman menampilkan kedua aduan miliknya, terbaru lebih dulu

#### Scenario: Aduan pengguna lain tidak tampil

- **WHEN** pengguna membuka `/complaints` sementara pengguna lain memiliki aduan
- **THEN** daftar tidak memuat aduan pengguna lain

#### Scenario: Detail aduan pengguna lain ditolak

- **WHEN** pengguna membuka `/complaints/{complaint}` milik pengguna lain
- **THEN** permintaan dijawab dengan status 403

### Requirement: Detail aduan menampilkan isi, lampiran, status, dan tanggapan

Halaman detail aduan milik pengguna SHALL menampilkan kategori, judul, deskripsi, kost terkait bila ada, tipe kamar terkait bila ada, status terbaru, tanggal pengajuan, lampiran melalui tautan bertanda tangan, serta tanggapan Admin beserta waktunya bila sudah ada.

#### Scenario: Detail memuat tanggapan Admin

- **WHEN** pengguna membuka detail aduan yang sudah ditanggapi
- **THEN** halaman menampilkan teks tanggapan dan waktu tanggapan

#### Scenario: Detail tanpa tanggapan

- **WHEN** pengguna membuka detail aduan berstatus `baru`
- **THEN** halaman menampilkan status `Baru` tanpa teks tanggapan

#### Scenario: Detail memuat lampiran bertanda tangan

- **WHEN** pengguna membuka detail aduan yang memiliki dua lampiran
- **THEN** kedua lampiran tersedia lewat tautan bertanda tangan

### Requirement: Aduan tidak dapat diubah atau dihapus setelah diajukan

Sistem SHALL NOT menyediakan perubahan isi aduan maupun penghapusan aduan oleh pengguna. Aduan SHALL berakhir dengan status `selesai` yang ditetapkan Admin.

#### Scenario: Tidak ada aksi ubah atau hapus

- **WHEN** pengguna membuka daftar atau detail aduannya
- **THEN** tidak tersedia aksi mengubah maupun menghapus aduan

#### Scenario: Permintaan hapus ditolak

- **WHEN** pengguna mengirim permintaan menghapus aduan
- **THEN** permintaan ditolak karena route tidak tersedia

### Requirement: Aduan boleh merujuk satu tipe kamar

Aduan berkategori `laporan_kost` SHALL menerima `room_type_id` opsional yang merujuk baris `room_types` pada kost terpilih. `room_type_id` SHALL NOT disimpan untuk kategori selain `laporan_kost`, dan saat kost atau tipe kamar terkait dihapus, rujukan pada aduan SHALL menjadi kosong tanpa menghapus aduan.

#### Scenario: Aduan ber-room menyimpan tipe kamar

- **WHEN** formulir berkategori `laporan_kost` dikirim dengan kost dan tipe kamar milik kost itu
- **THEN** aduan tersimpan dengan `kost_id` dan `room_type_id` terisi

#### Scenario: Tipe kamar bukan milik kost ditolak

- **WHEN** formulir berkategori `laporan_kost` mengirim `room_type_id` milik kost lain
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom tipe kamar

#### Scenario: Kategori lain mengabaikan tipe kamar

- **WHEN** formulir berkategori `kendala_sistem` dikirim dengan `room_type_id`
- **THEN** aduan tersimpan dengan `room_type_id` kosong

#### Scenario: Tipe kamar dihapus tidak menghapus aduan

- **WHEN** tipe kamar yang dirujuk sebuah aduan dihapus
- **THEN** aduan tetap ada dan `room_type_id`-nya kosong

### Requirement: Pengajuan aduan dari halaman detail tipe kamar

Halaman detail tipe kamar SHALL menampilkan tombol **Laporkan** bagi pengguna yang berhak mengajukan aduan. Tombol SHALL membuka formulir aduan dengan kost dan tipe kamar terisi dan terkunci, kategori `laporan_kost` terpilih. Guest yang menekan tombol SHALL melihat dialog login yang tautannya membawa parameter `redirect` kembali ke detail tipe kamar, bukan langsung diarahkan ke halaman masuk.

#### Scenario: Customer menekan Laporkan

- **WHEN** Customer terverifikasi menekan tombol Laporkan pada detail tipe kamar
- **THEN** formulir aduan terbuka dengan kost dan tipe kamar terkunci serta kategori `laporan_kost` terpilih

#### Scenario: Guest menekan Laporkan

- **WHEN** Guest menekan tombol Laporkan pada detail tipe kamar
- **THEN** dialog login ditampilkan dan Guest tidak langsung diarahkan ke halaman masuk

#### Scenario: Guest masuk dari dialog Laporkan

- **WHEN** Guest memilih tautan masuk pada dialog login Laporkan lalu menyelesaikan login
- **THEN** ia dikembalikan ke detail tipe kamar asal

#### Scenario: Jalur umum tetap tersedia

- **WHEN** pengguna membuka `/complaints/create` tanpa konteks tipe kamar
- **THEN** formulir tetap menyediakan pilihan kost untuk kategori `laporan_kost`

### Requirement: Daftar aduan Admin menampilkan tipe kamar terkait

Daftar dan detail aduan pada antrean Admin SHALL menampilkan tipe kamar terkait bila aduan merujuknya, di samping kost terkait yang sudah ada.

#### Scenario: Admin melihat aduan ber-room

- **WHEN** Admin membuka aduan yang merujuk tipe kamar
- **THEN** halaman menampilkan nama kost dan nama tipe kamar terkait
