# admin/complaint-handling Specification

## Purpose

Menyediakan antrean penanganan aduan bagi Admin, meliputi penyaringan, detail beserta lampiran, serta tanggapan yang mengubah status aduan.

## Requirements

### Requirement: Antrean aduan hanya dapat dibuka Admin aktif

Sistem SHALL mengizinkan Admin aktif dan terverifikasi membuka `/admin/complaints` beserta detail aduan. Customer, Pemilik Kost, dan Guest SHALL ditolak dengan status 403.

#### Scenario: Admin membuka antrean

- **WHEN** Admin aktif dan terverifikasi membuka `/admin/complaints`
- **THEN** daftar aduan ditampilkan

#### Scenario: Peran lain ditolak

- **WHEN** Customer atau Pemilik Kost membuka `/admin/complaints`
- **THEN** permintaan dijawab dengan status 403

#### Scenario: Guest ditolak

- **WHEN** Guest membuka `/admin/complaints`
- **THEN** permintaan dijawab dengan status 403 atau diarahkan ke halaman masuk

### Requirement: Daftar aduan menampilkan seluruh aduan terbaru secara berpaginasi

Halaman antrean SHALL menampilkan aduan seluruh pengguna, terurut dari yang terbaru, sepuluh baris per halaman, beserta judul, kategori, pengadu, status, dan waktu pengajuan.

#### Scenario: Aduan seluruh pengguna tampil

- **WHEN** Admin membuka antrean sementara aduan berasal dari beberapa pengguna
- **THEN** seluruh aduan tampil tanpa dibatasi pada satu pengadu

#### Scenario: Urutan terbaru lebih dulu

- **WHEN** terdapat aduan lama dan aduan baru
- **THEN** aduan baru tampil lebih dulu

#### Scenario: Paginasi sepuluh baris

- **WHEN** terdapat dua belas aduan
- **THEN** halaman pertama memuat sepuluh aduan dan halaman kedua memuat dua aduan

### Requirement: Daftar aduan dapat disaring status dan kategori

Antrean SHALL menerima penyaring `status` bernilai `baru`, `diproses`, atau `selesai`, `category` bernilai `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, atau `lainnya`, dan pencarian teks bebas `q`. Pencarian `q` SHALL mencocokkan judul, deskripsi, nama atau email pengadu, dan nama kost terkait secara tidak peka huruf besar-kecil. Ketiga parameter SHALL dapat dipakai bersamaan, nilainya SHALL bertahan pada URL dan paginasi, dan nilai penyaring yang tidak dikenal SHALL diabaikan sebagai tanpa penyaring.

#### Scenario: Saring status dan kategori bersamaan

- **WHEN** Admin membuka antrean dengan `status=diproses` dan `category=laporan_kost`
- **THEN** hanya aduan yang memenuhi kedua nilai itu yang tampil

#### Scenario: Penyaring bertahan saat berpindah halaman

- **WHEN** Admin membuka halaman kedua dari hasil yang tersaring
- **THEN** penyaring yang sama tetap diterapkan

#### Scenario: Nilai penyaring tidak dikenal diabaikan

- **WHEN** Admin membuka antrean dengan `status=kadaluarsa`
- **THEN** antrean tampil tanpa penyaring status dan tidak memuat galat

#### Scenario: Pencarian teks bebas

- **WHEN** Admin membuka antrean dengan `q` yang cocok dengan judul, deskripsi, pengadu, atau nama kost sebuah aduan
- **THEN** hanya aduan yang cocok dengan `q` yang tampil

#### Scenario: Pencarian digabung dengan penyaring

- **WHEN** Admin membuka antrean dengan `q` dan `status=baru`
- **THEN** hanya aduan yang cocok dengan `q` dan berstatus `baru` yang tampil

#### Scenario: Pencarian kosong atau hanya spasi diabaikan

- **WHEN** Admin membuka antrean dengan `q` kosong atau hanya spasi
- **THEN** antrean tampil tanpa penyaring pencarian dan tidak memuat galat

### Requirement: Detail aduan menampilkan pengadu, isi, kost, dan lampiran

Halaman detail SHALL menampilkan nama dan email pengadu, kategori, judul, deskripsi, kost terkait bila ada, tanggal pengajuan, status terbaru, tanggapan sebelumnya bila ada, serta seluruh lampiran melalui tautan bertanda tangan.

#### Scenario: Detail aduan berkost

- **WHEN** Admin membuka detail aduan berkategori `laporan_kost`
- **THEN** halaman menampilkan nama kost yang dilaporkan

#### Scenario: Detail aduan tanpa kost

- **WHEN** Admin membuka detail aduan berkategori `kendala_sistem`
- **THEN** halaman tidak menampilkan bagian kost dan tetap tampil tanpa galat

#### Scenario: Lampiran dapat dibuka Admin

- **WHEN** Admin membuka tautan bertanda tangan lampiran aduan
- **THEN** berkas lampiran ditampilkan

### Requirement: Admin mengubah status dan menulis tanggapan

Sistem SHALL mewajibkan Admin memilih status `baru`, `diproses`, atau `selesai` dan menulis tanggapan paling panjang 5000 karakter. Penyimpanan SHALL mengisi `admin_response`, `handled_by`, dan `responded_at`, serta mengganti status aduan sesuai pilihan tanpa urutan transisi yang dipaksakan.

#### Scenario: Tanggapan mengubah status

- **WHEN** Admin mengirim tanggapan dengan status `diproses`
- **THEN** aduan berstatus `diproses` dan `admin_response`, `handled_by`, serta `responded_at` terisi

#### Scenario: Tanggapan tanpa teks ditolak

- **WHEN** Admin mengirim perubahan status tanpa teks tanggapan
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom tanggapan

#### Scenario: Aduan selesai dapat ditanggapi ulang

- **WHEN** Admin mengirim tanggapan baru berstatus `diproses` untuk aduan yang sudah `selesai`
- **THEN** status berubah menjadi `diproses` dan tanggapan terbaru menggantikan tanggapan sebelumnya

#### Scenario: Status di luar daftar ditolak

- **WHEN** Admin mengirim status `ditutup`
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom status

### Requirement: Tanggapan aduan dan notifikasi tersimpan bersama

Perubahan status, tanggapan, dan notifikasi bagi pengadu SHALL ditulis dalam satu transaksi. Bila salah satu gagal, SHALL NOT ada perubahan status, tanggapan, maupun notifikasi yang tersimpan.

#### Scenario: Tanggapan berhasil menyimpan keduanya

- **WHEN** Admin mengirim tanggapan yang sah
- **THEN** aduan berubah dan satu notifikasi bagi pengadu tersimpan

#### Scenario: Kegagalan notifikasi membatalkan tanggapan

- **WHEN** penulisan notifikasi gagal saat tanggapan diproses
- **THEN** status dan tanggapan aduan kembali seperti sebelum permintaan

### Requirement: Admin tidak mengubah isi aduan maupun menghapusnya

Sistem SHALL NOT menyediakan perubahan kategori, judul, deskripsi, kost terkait, atau lampiran aduan oleh Admin, dan SHALL NOT menyediakan penghapusan aduan.

#### Scenario: Tidak ada aksi hapus aduan

- **WHEN** Admin membuka antrean atau detail aduan
- **THEN** tidak tersedia aksi menghapus aduan

#### Scenario: Permintaan hapus ditolak

- **WHEN** Admin mengirim permintaan menghapus aduan
- **THEN** permintaan ditolak karena route tidak tersedia
