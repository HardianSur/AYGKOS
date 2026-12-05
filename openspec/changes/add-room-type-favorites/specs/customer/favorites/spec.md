# Spec Delta

## Purpose

Menyimpan tipe kamar yang diminati Customer dan menyajikannya kembali sebagai daftar yang selalu mencerminkan ketersediaan terbaru, tanpa menghapus minat Customer ketika kondisi tipe kamar berubah sementara.

## ADDED Requirements

### Requirement: Customer menyimpan tipe kamar sebagai favorit

Customer terautentikasi SHALL dapat menyimpan satu tipe kamar sebagai favorit. Penyimpanan SHALL hanya diterima bila tipe kamar berstatus `aktif`, kost berstatus `disetujui`, pemilik kost aktif, dan tipe kamar maupun kost belum dihapus lunak. Menyimpan pasangan Customer dan tipe kamar yang sama SHALL NOT menambah baris kedua. Guest dan peran selain Customer SHALL ditolak.

#### Scenario: Customer memfavoritkan tipe kamar yang tampil di detail

- **WHEN** Customer memilih favorit pada tipe kamar `aktif` milik kost `disetujui` dengan pemilik aktif
- **THEN** satu baris favorit tersimpan dan penanda favorit aktif pada tipe kamar tersebut

#### Scenario: Menyimpan ulang favorit yang sama tidak menggandakan baris

- **WHEN** Customer memilih favorit pada tipe kamar yang sudah ada di daftar favoritnya
- **THEN** permintaan berhasil tanpa menambah baris kedua

#### Scenario: Tipe kamar nonaktif tidak dapat difavoritkan

- **WHEN** Customer meminta menyimpan favorit pada tipe kamar berstatus `nonaktif`
- **THEN** permintaan ditolak dan tidak ada baris favorit yang tersimpan

#### Scenario: Tipe kamar dari kost nonpublik tidak dapat difavoritkan

- **WHEN** Customer meminta menyimpan favorit pada tipe kamar yang kostnya belum disetujui, ditangguhkan, nonaktif, terhapus lunak, atau pemiliknya nonaktif
- **THEN** permintaan ditolak dan tidak ada baris favorit yang tersimpan

#### Scenario: Guest dan peran lain tidak dapat menyimpan favorit

- **WHEN** Guest atau pengguna berperan selain Customer meminta menyimpan favorit
- **THEN** permintaan ditolak

### Requirement: Customer menghapus favorit miliknya

Customer SHALL dapat menghapus favorit miliknya, termasuk ketika tipe kamar atau kost sudah nonaktif atau terhapus lunak. Customer SHALL NOT dapat menghapus favorit milik Customer lain. Favorit yang dihapus SHALL hilang dari basis data, bukan hanya ditandai terhapus.

#### Scenario: Menghapus favorit yang tipenya sudah tidak tersedia

- **WHEN** Customer menghapus favorit yang tipe kamarnya sudah nonaktif atau terhapus lunak
- **THEN** baris favorit terhapus dan tipe kamar tidak lagi muncul pada daftar favoritnya

#### Scenario: Menghapus favorit milik Customer lain ditolak

- **WHEN** Customer meminta menghapus baris favorit milik Customer lain
- **THEN** permintaan ditolak dan baris favorit tetap ada

#### Scenario: Tipe kamar yang dihapus permanen menghapus favoritnya

- **WHEN** tipe kamar yang difavoritkan dihapus permanen dari basis data
- **THEN** baris favorit yang menunjuk tipe kamar tersebut ikut terhapus

### Requirement: Daftar favorit menampilkan seluruh item dengan status ketersediaan

Daftar favorit SHALL menampilkan seluruh favorit Customer, terbaru lebih dahulu, beserta status ketersediaan yang dihitung saat dibaca. Item berstatus `penuh` dan `tidak tersedia` SHALL tetap ditampilkan, bukan disembunyikan.

#### Scenario: Daftar memuat item yang tidak tersedia

- **WHEN** Customer membuka daftar favorit yang berisi tipe kamar tersedia, penuh, dan tidak tersedia
- **THEN** ketiga baris ditampilkan dengan status masing-masing

#### Scenario: Perubahan data langsung terlihat

- **WHEN** Pemilik Kost mengubah harga, nama, atau ketersediaan tipe kamar yang difavoritkan
- **THEN** daftar favorit menampilkan nilai terbaru pada kunjungan berikutnya

### Requirement: Status ketersediaan ditentukan oleh tipe kamar dan kost

Status SHALL bernilai `tersedia` ketika tipe kamar `aktif`, `available_rooms` lebih besar dari nol, dan kost publik. Status SHALL bernilai `penuh` ketika tipe kamar `aktif` dan kost publik tetapi `available_rooms` nol. Status SHALL bernilai `tidak tersedia` ketika tipe kamar nonaktif atau terhapus lunak, kost tidak publik atau terhapus lunak, atau pemilik nonaktif.

#### Scenario: Tipe kamar penuh tetap tampil

- **WHEN** tipe kamar favorit berstatus `aktif` dengan `available_rooms` nol dan kostnya publik
- **THEN** baris tampil dengan status `penuh`, dapat dibuka ke detail kost, dan aksi mengajukan sewa tidak tersedia

#### Scenario: Tipe kamar nonaktif tetap tampil sebagai tidak tersedia

- **WHEN** tipe kamar favorit dinonaktifkan Pemilik Kost
- **THEN** baris tetap tampil dengan status `tidak tersedia` dan hanya dapat dihapus dari favorit

#### Scenario: Kost yang berhenti publik menandai favorit tidak tersedia

- **WHEN** kost favorit ditangguhkan, dinonaktifkan, dihapus lunak, atau pemiliknya dinonaktifkan Admin
- **THEN** seluruh favorit pada kost tersebut tampil dengan status `tidak tersedia`

#### Scenario: Favorit kembali tersedia tanpa aksi Customer

- **WHEN** tipe kamar yang sebelumnya `penuh` atau `tidak tersedia` kembali aktif dan memiliki kamar tersedia pada kost publik
- **THEN** baris favorit yang sama tampil dengan status `tersedia` tanpa perlu difavoritkan ulang

### Requirement: Favorit bertahan saat kondisi tipe kamar berubah

Perubahan status tipe kamar, status kost, status akun pemilik, atau penghapusan lunak SHALL NOT menghapus baris favorit. Baris favorit SHALL hanya dihapus ketika Customer menghapusnya atau ketika tipe kamar dihapus permanen.

#### Scenario: Menonaktifkan tipe kamar tidak menghapus favorit

- **WHEN** Pemilik Kost menonaktifkan tipe kamar yang sudah difavoritkan
- **THEN** baris favorit tetap tersimpan dan kembali berstatus `tersedia` bila tipe kamar diaktifkan lagi

#### Scenario: Menghapus lunak kost tidak menghapus favorit

- **WHEN** Pemilik Kost menghapus kost secara lunak
- **THEN** baris favorit tetap tersimpan dengan status `tidak tersedia`

### Requirement: Guest diarahkan ke login sebelum memfavoritkan

Guest yang memilih aksi favorit SHALL diarahkan ke halaman login dan setelah berhasil login SHALL dikembalikan ke halaman detail kost asal. Tidak ada favorit yang tersimpan sebelum Customer terautentikasi.

#### Scenario: Guest memilih favorit

- **WHEN** Guest memilih aksi favorit pada halaman detail kost
- **THEN** Guest diarahkan ke login dan tidak ada baris favorit yang tersimpan

#### Scenario: Setelah login kembali ke detail kost

- **WHEN** Guest menyelesaikan login setelah memilih aksi favorit
- **THEN** ia dikembalikan ke halaman detail kost yang sama dan dapat memilih favorit lagi
