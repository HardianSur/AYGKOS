# admin/kost-deletion-review Specification

## Purpose

Menampilkan permintaan hapus kost kepada Admin, beserta keputusan untuk menyetujui penghapusan permanen atau menolaknya dengan alasan yang dapat dibaca Pemilik Kost.

## Requirements

### Requirement: Keputusan permintaan hapus hanya untuk Admin

Sistem SHALL hanya mengizinkan Admin aktif dan terverifikasi melihat permintaan hapus beserta memutuskan persetujuan atau penolakannya. Peran lain dan Guest SHALL ditolak.

#### Scenario: Admin membuka detail permintaan

- **WHEN** Admin membuka detail kost yang memiliki permintaan hapus
- **THEN** halaman menampilkan alasan dan waktu permintaan tersebut

#### Scenario: Peran lain ditolak

- **WHEN** Pemilik Kost atau Customer mengirim keputusan atas permintaan hapus
- **THEN** permintaan dijawab dengan status 403

### Requirement: Persetujuan menghapus kost secara permanen

Menyetujui permintaan hapus SHALL menghilangkan baris kost beserta foto, tipe kamar, dokumen, fasilitas, dan peraturannya, serta menghapus berkas foto dan dokumennya dari penyimpanan. Penghapusan SHALL hanya berlaku setelah keputusan Admin.

#### Scenario: Setujui menghapus seluruh data

- **WHEN** Admin menyetujui permintaan hapus sebuah kost
- **THEN** kost dan seluruh data turunannya tidak lagi tersimpan

#### Scenario: Berkas ikut terhapus

- **WHEN** Admin menyetujui permintaan hapus kost yang memiliki foto dan dokumen
- **THEN** berkas foto dan dokumennya tidak lagi tersedia pada penyimpanan

#### Scenario: Aduan lama tetap tersimpan

- **WHEN** kost yang dirujuk sebuah aduan dihapus lewat persetujuan
- **THEN** aduan tetap tersimpan dan rujukan kostnya menjadi kosong

### Requirement: Penolakan memerlukan alasan dan mengembalikan kost

Menolak permintaan hapus SHALL mewajibkan alasan 10 sampai 500 karakter, menghapus penanda permintaan, menyimpan alasan penolakan, mengembalikan setiap tipe kamar ke status sebelum beku lalu mengosongkan status sebelum beku, dan mengembalikan kost ke keadaan dapat dikelola Pemilik Kost.

#### Scenario: Tolak dengan alasan

- **WHEN** Admin menolak permintaan hapus dengan alasan
- **THEN** penanda permintaan hilang, alasan penolakan tersimpan, dan kost tidak berubah statusnya

#### Scenario: Tolak tanpa alasan ditolak

- **WHEN** Admin menolak permintaan hapus tanpa mengisi alasan
- **THEN** permintaan ditolak dan permintaan hapus tetap menunggu

#### Scenario: Pemilik dapat mengelola kembali

- **WHEN** permintaan hapus ditolak Admin
- **THEN** Pemilik Kost dapat mengubah, menonaktifkan, atau mengajukan ulang kost sesuai statusnya

#### Scenario: Tipe kamar kembali ke status sebelumnya

- **WHEN** Admin menolak permintaan hapus pada kost yang tipe kamarnya dibekukan
- **THEN** setiap tipe kamar kembali ke status `aktif` atau `nonaktif` sebelum beku dan dapat dikelola kembali

### Requirement: Keputusan permintaan tidak dapat diulang

Sistem SHALL memproses satu keputusan untuk satu permintaan. Upaya kedua atas permintaan yang sudah diputuskan SHALL ditolak tanpa mengubah data maupun mengirim notifikasi tambahan.

#### Scenario: Keputusan kedua ditolak

- **WHEN** Admin lain menyetujui permintaan yang sudah disetujui
- **THEN** permintaan ditolak karena kost sudah tidak ada

#### Scenario: Tolak setelah setuju ditolak

- **WHEN** Admin menolak permintaan yang sudah disetujui
- **THEN** permintaan ditolak dan tidak ada perubahan data

### Requirement: Admin tidak menghapus kost tanpa permintaan

Admin SHALL NOT menghapus kost yang tidak memiliki permintaan hapus. Penghapusan oleh Admin hanya tersedia sebagai keputusan atas permintaan Pemilik Kost.

#### Scenario: Hapus tanpa permintaan ditolak

- **WHEN** Admin mengirim permintaan hapus untuk kost tanpa permintaan dari pemilik
- **THEN** permintaan ditolak dan kost tetap tersimpan
