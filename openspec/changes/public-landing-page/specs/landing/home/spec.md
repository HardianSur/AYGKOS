# Spec Delta

## Purpose

Menyediakan halaman awal publik di `/` yang dapat dibuka siapa pun, memperkenalkan AYGKOS, menampilkan kost yang benar-benar tampil kepada publik, dan memberi jalan masuk ke akun tanpa mengklaim fungsi yang belum dibangun.

## ADDED Requirements

### Requirement: Halaman awal dapat dibuka siapa pun

Rute `/` SHALL merender halaman landing untuk pengunjung yang belum masuk maupun pengguna yang sudah masuk pada peran mana pun, tanpa pengalihan dan tanpa galat otorisasi.

#### Scenario: Tamu membuka halaman awal

- **WHEN** pengunjung yang belum masuk membuka `/`
- **THEN** permintaan dijawab berhasil dan halaman landing ditampilkan

#### Scenario: Customer yang sudah masuk membuka halaman awal

- **WHEN** akun Customer yang sudah masuk membuka `/`
- **THEN** permintaan dijawab berhasil dan halaman landing yang sama ditampilkan

#### Scenario: Pemilik Kost dan Admin membuka halaman awal

- **WHEN** akun Pemilik Kost atau Admin yang sudah masuk membuka `/`
- **THEN** permintaan dijawab berhasil dan halaman landing yang sama ditampilkan

### Requirement: Navbar menyesuaikan status masuk

Navbar landing SHALL menampilkan tautan masuk dan daftar bagi pengunjung yang belum masuk, dan SHALL menampilkan identitas akun beserta kendali keluar bagi pengguna yang sudah masuk. Setiap tautan dan kendali pada navbar SHALL menuju tujuan yang benar-benar ada.

#### Scenario: Tamu melihat tautan masuk dan daftar

- **WHEN** pengunjung yang belum masuk membuka halaman landing
- **THEN** navbar memuat tautan menuju halaman masuk dan halaman daftar, dan tidak memuat kendali keluar

#### Scenario: Pengguna masuk melihat akunnya

- **WHEN** pengguna yang sudah masuk membuka halaman landing
- **THEN** navbar memuat nama atau identitas akun serta kendali keluar, dan tidak memuat tautan masuk atau daftar

#### Scenario: Kendali keluar berfungsi

- **WHEN** pengguna yang sudah masuk menekan kendali keluar pada navbar landing
- **THEN** sesinya berakhir dan pengguna kembali ke halaman landing sebagai tamu

#### Scenario: Tidak ada tautan tanpa tujuan

- **WHEN** halaman landing dirender
- **THEN** setiap tautan dan tombol menuju rute yang ada atau bagian halaman yang ada, dan tidak ada kendali yang mengabaikan tekanannya

### Requirement: Panel pencarian tampil dalam keadaan belum aktif

Halaman landing SHALL menampilkan panel pencarian berisi isian lokasi dan pilihan tipe kost pada hero, dan SHALL menyatakan secara tertulis bahwa pencarian belum tersedia. Kendali pengirim panel SHALL berstatus nonaktif sehingga tidak ada masukan pengguna yang diterima lalu diabaikan.

#### Scenario: Panel pencarian tampil

- **WHEN** halaman landing dirender
- **THEN** hero memuat isian lokasi dan pilihan tipe kost beserta keterangan tertulis bahwa pencarian segera hadir

#### Scenario: Pengirim tidak dapat ditekan

- **WHEN** pengguna mencoba menekan kendali pengirim panel pencarian
- **THEN** kendali berstatus nonaktif dan tidak ada permintaan pencarian yang dikirim

#### Scenario: Masukan tidak menghilang tanpa penjelasan

- **WHEN** pengguna mengetik pada isian lokasi
- **THEN** keterangan bahwa pencarian belum tersedia tetap terlihat bersama isian tersebut

### Requirement: Daftar kost terbaru hanya memuat kost yang tampil publik

Halaman landing SHALL menampilkan paling banyak enam kartu kost yang berstatus `disetujui`, belum dihapus secara lunak, dan dimiliki akun yang aktif, diurutkan dari `created_at` terbaru. Setiap kartu SHALL memuat foto utama, nama, kota, tipe kost, harga sewa bulanan termurah dari tipe kamar `aktif`, jumlah kamar tersedia sebagai penjumlahan `available_rooms` seluruh tipe kamar `aktif`, dan paling banyak empat ikon fasilitas kost. Kost tanpa tipe kamar `aktif` SHALL NOT ditampilkan pada daftar ini.

#### Scenario: Kartu memuat ikon fasilitas dari basis data

- **WHEN** sebuah kost pada daftar memiliki fasilitas `WiFi` dan `AC` yang tersimpan di `kost_facilities`
- **THEN** kartunya menampilkan ikon `wifi` dan `snowflake` sesuai kolom `facilities.icon`, tanpa ikon fasilitas yang tidak dimiliki kost tersebut

#### Scenario: Badge "Baru" hanya dari tanggal dibuat

- **WHEN** sebuah kost pada daftar dibuat 3 hari lalu dan kost lain dibuat 40 hari lalu
- **THEN** hanya kartu kost pertama yang menampilkan badge "Baru", dan tidak ada badge yang ditampilkan atas dasar lain

#### Scenario: Kost menunggu verifikasi tidak muncul

- **WHEN** halaman landing dirender dan terdapat kost berstatus `menunggu_verifikasi`
- **THEN** kost tersebut tidak muncul pada daftar kost terbaru

#### Scenario: Kost milik akun nonaktif tidak muncul

- **WHEN** akun pemilik sebuah kost berstatus `disetujui` dinonaktifkan
- **THEN** kost miliknya tidak muncul pada daftar kost terbaru

#### Scenario: Harga dan kamar dihitung dari tipe kamar aktif

- **WHEN** sebuah kost memiliki tipe kamar `aktif` berharga Rp 800.000 dengan 3 kamar tersedia dan tipe kamar `aktif` berharga Rp 1.200.000 dengan 2 kamar tersedia, serta satu tipe kamar `nonaktif`
- **THEN** kartunya menampilkan harga mulai Rp 800.000 dan 5 kamar tersedia

#### Scenario: Kost tanpa tipe kamar aktif dilewati

- **WHEN** sebuah kost berstatus `disetujui` hanya memiliki tipe kamar `nonaktif`
- **THEN** kost tersebut tidak muncul pada daftar kost terbaru

#### Scenario: Urutan dari yang terbaru

- **WHEN** halaman landing dirender dan terdapat lebih dari enam kost yang memenuhi syarat
- **THEN** yang ditampilkan adalah enam kost dengan `created_at` terbaru, terurut menurun

### Requirement: Bagian kosong disembunyikan, bukan diisi contoh

Halaman landing SHALL menyembunyikan daftar kost terbaru dan bagian lokasi populer ketika tidak ada kost yang memenuhi syarat tampil publik. Halaman SHALL NOT menampilkan nama kost, harga, jumlah kamar, foto, atau kota yang tidak berasal dari basis data.

#### Scenario: Belum ada kost yang disetujui

- **WHEN** belum ada satu pun kost yang memenuhi syarat tampil publik
- **THEN** daftar kost terbaru dan bagian lokasi populer tidak dirender, dan halaman tetap menampilkan hero serta footer tanpa galat

#### Scenario: Tidak ada data contoh

- **WHEN** halaman landing dirender
- **THEN** tidak ada kost, harga, jumlah kamar, atau kota yang ditampilkan selain yang berasal dari basis data

### Requirement: Lokasi populer berasal dari kota kost yang tampil publik

Bagian lokasi populer SHALL hanya memuat kota yang benar-benar dimiliki kost pada daftar kost terbaru, dengan nama kota sebagai label dan foto kota dari `public/images/landing/city-<slug>.webp` bila berkasnya ada. Jumlah kartu kota SHALL tidak melebihi jumlah kota berbeda yang tersedia pada daftar tersebut. Kota tanpa foto SHALL tetap tampil dengan namanya dan tanpa gambar.

#### Scenario: Kota tanpa kost tidak tampil

- **WHEN** daftar kost terbaru hanya memuat kost di Bandung dan Jatinangor
- **THEN** bagian lokasi populer hanya menampilkan Bandung dan Jatinangor

#### Scenario: Satu kartu per kota

- **WHEN** tiga kost pada daftar terbaru berada di kota yang sama
- **THEN** kota tersebut muncul satu kali pada bagian lokasi populer

#### Scenario: Kota tanpa foto tetap bernama

- **WHEN** sebuah kota pada daftar tidak memiliki berkas `city-<slug>.webp`
- **THEN** kartu kota itu tetap dirender dengan namanya tanpa gambar dan tanpa galat

#### Scenario: Tidak ada panah ke halaman yang belum ada

- **WHEN** bagian lokasi populer dirender sebelum halaman hasil pencarian dibangun
- **THEN** kartu kota tidak memuat kendali yang menjanjikan halaman tujuan yang belum ada

### Requirement: Hero menampilkan ringkasan data nyata

Hero SHALL menampilkan ringkasan berisi jumlah kost yang tampil pada halaman dan jumlah kota berbeda pada daftar tersebut, keduanya dihitung dari data yang sama dengan daftar kost. Hero SHALL NOT menampilkan peta, penanda lokasi, atau klaim radius. Ringkasan SHALL tidak dirender ketika daftar kost kosong.

#### Scenario: Ringkasan mengikuti isi daftar

- **WHEN** daftar kost memuat empat kost di dua kota berbeda
- **THEN** hero menampilkan empat kost dan dua kota

#### Scenario: Tanpa kost tidak ada ringkasan

- **WHEN** tidak ada kost yang memenuhi syarat tampil publik
- **THEN** hero tidak menampilkan ringkasan maupun penanda peta

### Requirement: Tautan bagian hanya menuju bagian yang dirender

Navbar landing SHALL menampilkan tautan bagian halaman ("Beranda", "Cari Kost", dan nama bagian daftar kost) yang menunjuk anchor, dan SHALL NOT merender tautan ke bagian yang tidak dirender pada kunjungan tersebut.

#### Scenario: Bagian kost kosong menghilangkan tautannya

- **WHEN** tidak ada kost yang memenuhi syarat tampil publik
- **THEN** navbar tidak memuat tautan ke bagian daftar kost

### Requirement: Tema mengikuti preferensi aplikasi

Halaman landing SHALL memakai preferensi tampilan aplikasi yang tersimpan, bukan preferensi tersendiri, sehingga pergantian mode terang atau gelap pada landing berlaku pada halaman aplikasi lain dan sebaliknya.

#### Scenario: Perubahan tema berlaku lintas halaman

- **WHEN** pengguna mengganti mode tampilan dari halaman landing lalu membuka halaman aplikasi lain
- **THEN** halaman aplikasi lain memakai mode tampilan yang sama

### Requirement: Halaman landing memenuhi struktur dokumen dan aksesibilitas dasar

Halaman landing SHALL memiliki satu judul tingkat pertama, elemen `header`, `nav`, `main`, dan `footer`, atribut `lang` bernilai `id`, judul dokumen yang unik, tautan lompat ke konten utama sebagai sasaran fokus pertama, serta seluruh gambar dengan atribut `alt` dan ruang yang dipesan agar tata letak tidak bergeser saat gambar dimuat.

#### Scenario: Pengguna keyboard melewati navigasi

- **WHEN** pengguna keyboard menekan `Tab` pertama kali pada halaman landing
- **THEN** sasaran fokus berpindah ke tautan lompat ke konten utama

#### Scenario: Judul dokumen unik

- **WHEN** halaman landing dibuka
- **THEN** judul dokumen memuat nama AYGKOS dan bukan judul bawaan templat