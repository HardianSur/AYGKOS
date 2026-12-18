# customer/favorites Specification

## Purpose

Menyimpan tipe kamar yang diminati Customer dan menyajikannya kembali sebagai daftar yang selalu mencerminkan ketersediaan terbaru, tanpa menghapus minat Customer ketika kondisi tipe kamar berubah sementara.

## Requirements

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

### Requirement: Customer menghapus beberapa favorit sekaligus

Customer SHALL dapat memilih satu atau lebih favorit pada halaman daftar dan menghapusnya dalam satu permintaan. Penghapusan SHALL hanya menghapus favorit milik Customer yang meminta; ID milik Customer lain SHALL diabaikan.

#### Scenario: Menghapus beberapa favorit terpilih

- **WHEN** Customer memilih dua favorit lalu menekan Hapus terpilih dan mengonfirmasi
- **THEN** kedua baris terhapus dan daftar diperbarui tanpa memuat ulang halaman penuh

#### Scenario: Jumlah terpilih ditampilkan

- **WHEN** Customer memilih beberapa favorit
- **THEN** tombol hapus menampilkan jumlah favorit yang dipilih

#### Scenario: ID favorit Customer lain tidak terhapus

- **WHEN** permintaan menghapus menyertakan ID favorit milik Customer lain
- **THEN** ID tersebut diabaikan dan favorit Customer lain tetap ada

### Requirement: Daftar favorit menampilkan seluruh item dengan status ketersediaan

Daftar favorit SHALL menampilkan seluruh favorit Customer, terbaru lebih dahulu, beserta status ketersediaan yang dihitung saat dibaca. Item berstatus `penuh` dan `tidak tersedia` SHALL tetap ditampilkan, bukan disembunyikan.

#### Scenario: Daftar memuat item yang tidak tersedia

- **WHEN** Customer membuka daftar favorit yang berisi tipe kamar tersedia, penuh, dan tidak tersedia
- **THEN** ketiga baris ditampilkan dengan status masing-masing

#### Scenario: Perubahan data langsung terlihat

- **WHEN** Pemilik Kost mengubah harga, nama, atau ketersediaan tipe kamar yang difavoritkan
- **THEN** daftar favorit menampilkan nilai terbaru pada kunjungan berikutnya

### Requirement: Favorit dapat disaring dan dihubungi

Daftar favorit SHALL dapat disaring berdasarkan tipe kost `putra`, `putri`, atau `campur`, dengan pilihan `Semua` sebagai bawaan. Baris favorit SHALL menautkan WhatsApp pemilik kost dengan pesan awal berisi nama tipe kamar dan nama kost bila nomor tersedia.

#### Scenario: Daftar disaring berdasarkan tipe kost

- **WHEN** Customer memilih filter `Putri`
- **THEN** hanya favorit pada kost bertipe `putri` yang ditampilkan, dan filter aktif ditandai pada halaman

#### Scenario: Baris menautkan WhatsApp pemilik

- **WHEN** Customer memilih tombol Hubungi Pemilik pada baris favorit yang kostnya memiliki nomor WhatsApp
- **THEN** `wa.me` terbuka dengan pesan awal berisi nama tipe kamar dan nama kost

#### Scenario: Nomor WhatsApp tidak tersedia

- **WHEN** baris favorit tidak memiliki nomor WhatsApp pemilik
- **THEN** halaman menampilkan keterangan bahwa nomor belum tersedia tanpa tautan

### Requirement: Status ketersediaan ditentukan oleh tipe kamar dan kost

Status SHALL bernilai `tersedia` ketika tipe kamar `aktif`, `available_rooms` lebih besar dari nol, dan kost publik. Status SHALL bernilai `penuh` ketika tipe kamar `aktif` dan kost publik tetapi `available_rooms` nol. Status SHALL bernilai `tidak tersedia` ketika tipe kamar berstatus selain `aktif` termasuk `ditangguhkan`, tipe kamar terhapus lunak, kost tidak publik atau terhapus lunak, atau pemilik nonaktif.

#### Scenario: Tipe kamar penuh tetap tampil

- **WHEN** tipe kamar favorit berstatus `aktif` dengan `available_rooms` nol dan kostnya publik
- **THEN** baris tampil dengan status `penuh`, dapat dibuka ke detail kost, dan aksi mengajukan sewa tidak tersedia

#### Scenario: Tipe kamar nonaktif tetap tampil sebagai tidak tersedia

- **WHEN** tipe kamar favorit dinonaktifkan Pemilik Kost
- **THEN** baris tetap tampil dengan status `tidak tersedia` dan hanya dapat dihapus dari favorit

#### Scenario: Tipe kamar ditangguhkan tampil sebagai tidak tersedia

- **WHEN** tipe kamar favorit dibekukan menjadi `ditangguhkan` karena kostnya menunggu keputusan permintaan hapus
- **THEN** baris tetap tampil dengan status `tidak tersedia` dan tidak dihitung sebagai kamar tersedia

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

Guest yang memilih aksi favorit pada halaman detail kost SHALL melihat dialog yang meminta login terlebih dahulu, dengan tautan masuk yang membawa parameter `redirect` kembali ke halaman detail kost asal. Setelah berhasil login, Guest SHALL dikembalikan ke halaman detail kost asal. Tidak ada favorit yang tersimpan sebelum Customer terautentikasi.

#### Scenario: Guest memilih favorit

- **WHEN** Guest memilih aksi favorit pada halaman detail kost
- **THEN** dialog login ditampilkan, Guest tidak langsung diarahkan ke halaman login, dan tidak ada baris favorit yang tersimpan

#### Scenario: Tautan masuk membawa tujuan kembali

- **WHEN** Guest memilih tautan masuk pada dialog login favorit
- **THEN** halaman login dibuka dengan parameter `redirect` menuju detail kost asal

#### Scenario: Setelah login kembali ke detail kost

- **WHEN** Guest menyelesaikan login setelah memilih aksi favorit
- **THEN** ia dikembalikan ke halaman detail kost yang sama dan dapat memilih favorit lagi

#### Scenario: Guest memilih favorit pada tipe kamar lain

- **WHEN** Guest memilih aksi favorit pada bagian tipe kamar lain di halaman detail kost
- **THEN** dialog login yang sama ditampilkan tanpa menyimpan favorit

### Requirement: Kartu kost menawarkan aksi favorit

Kartu kost pada halaman publik SHALL menampilkan ikon favorit untuk Guest dan Customer. Customer yang memilih ikon SHALL menyimpan tipe kamar termurah yang tampil pada kartu, yaitu tipe kamar `aktif` dengan harga terendah pada kost tersebut, dan ikon SHALL menandai kartu ketika favorit itu tersimpan. Guest yang memilih ikon SHALL melihat dialog yang meminta login tanpa menyimpan favorit. Peran selain Customer SHALL NOT melihat aksi favorit.

#### Scenario: Guest memilih ikon favorit pada kartu

- **WHEN** Guest memilih ikon favorit pada kartu kost
- **THEN** dialog login tampil dan tidak ada baris favorit yang tersimpan

#### Scenario: Customer menyimpan favorit dari kartu

- **WHEN** Customer memilih ikon favorit pada kartu kost yang menampilkan tipe kamar termurah
- **THEN** tipe kamar termurah tersimpan sebagai favorit dan ikon pada kartu aktif

#### Scenario: Customer menghapus favorit dari kartu

- **WHEN** Customer memilih ikon favorit yang sudah aktif pada kartu kost
- **THEN** baris favorit untuk tipe kamar termurah terhapus dan ikon kembali tidak aktif

### Requirement: Navigasi publik menautkan daftar favorit

Navbar publik SHALL menampilkan tiga menu untuk Guest dan Customer: Beranda, Cari Kost, dan Favorit. Tautan Favorit SHALL mengarah ke daftar favorit Customer; Guest yang memilihnya SHALL diarahkan ke login dan dikembalikan ke daftar favorit setelah berhasil masuk.

#### Scenario: Guest membuka favorit dari navbar

- **WHEN** Guest memilih menu Favorit
- **THEN** Guest diarahkan ke login dan setelah berhasil masuk kembali ke daftar favorit

#### Scenario: Customer membuka favorit dari navbar

- **WHEN** Customer memilih menu Favorit pada navbar publik
- **THEN** daftar favorit miliknya tampil
