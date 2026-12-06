# Spec Delta

## ADDED Requirements

### Requirement: Master dapat disaring menurut permintaan hapus

Halaman master SHALL menerima penyaring permintaan hapus bernilai `1` untuk menampilkan hanya kost dengan permintaan menunggu, dan mengabaikan nilai lain. Penyaring SHALL dapat digabung dengan penyaring status dan tanggal, serta bertahan pada tautan paginasi.

#### Scenario: Hanya permintaan menunggu tampil

- **WHEN** Admin membuka master dengan `permintaan_hapus=1`
- **THEN** tabel hanya memuat kost yang permintaan hapusnya belum diputuskan

#### Scenario: Penyaring digabung status

- **WHEN** Admin membuka master dengan `permintaan_hapus=1` dan `status=disetujui`
- **THEN** tabel hanya memuat kost `disetujui` yang permintaan hapusnya menunggu

#### Scenario: Nilai penyaring lain diabaikan

- **WHEN** Admin membuka master dengan `permintaan_hapus=0`
- **THEN** tidak ada penyaringan permintaan hapus yang diterapkan dan halaman tampil tanpa galat

## MODIFIED Requirements

### Requirement: Master menampilkan seluruh kost berpaginasi sepuluh baris

Halaman master SHALL menampilkan seluruh kost yang belum dihapus secara lunak tanpa memandang statusnya, sepuluh baris per halaman, terurut dari pengajuan terbaru. Setiap baris SHALL memuat nomor urut, nama kost, nama pemilik, status verifikasi, tanggal pengajuan, dan penanda bila permintaan hapusnya menunggu, serta menyediakan tautan menuju halaman detail kost tersebut.

#### Scenario: Halaman memuat sepuluh baris

- **WHEN** basis data berisi dua puluh lima kost dan Admin membuka halaman pertama
- **THEN** halaman menampilkan sepuluh baris dan navigasi menuju tiga halaman

#### Scenario: Seluruh status tampil tanpa filter

- **WHEN** Admin membuka halaman master tanpa memilih filter apa pun
- **THEN** kost berstatus `menunggu_verifikasi`, `disetujui`, `ditolak`, `ditangguhkan`, dan `nonaktif` sama-sama dapat muncul

#### Scenario: Tidak ada query string berarti tanpa filter

- **WHEN** Admin membuka `/admin/kosts` tanpa parameter apa pun
- **THEN** halaman memakai filter kosong dan menampilkan kost dari semua status

#### Scenario: Urutan dari pengajuan terbaru

- **WHEN** Admin membuka halaman pertama tanpa filter
- **THEN** baris teratas adalah kost dengan tanggal pengajuan paling akhir

#### Scenario: Kost terhapus lunak tidak tampil

- **WHEN** sebuah kost dihapus secara lunak
- **THEN** kost tersebut tidak muncul pada tabel maupun dihitung dalam jumlah baris

#### Scenario: Baris menampilkan permintaan hapus

- **WHEN** sebuah kost memiliki permintaan hapus yang menunggu
- **THEN** baris kost tersebut menampilkan penanda permintaan hapus

#### Scenario: Baris menuju detail

- **WHEN** Admin memilih satu baris kost pada tabel
- **THEN** halaman detail kost tersebut ditampilkan
