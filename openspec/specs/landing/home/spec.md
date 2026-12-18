# home Specification

## Purpose

Menyediakan halaman awal publik di `/` yang dapat dibuka siapa pun, memperkenalkan AYGKOS, menampilkan kost yang benar-benar tampil kepada publik, dan memberi jalan masuk ke akun tanpa mengklaim fungsi yang belum dibangun.

## Requirements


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

Navbar landing SHALL menampilkan tautan masuk dan daftar bagi pengunjung yang belum masuk, dan SHALL menampilkan identitas akun, lonceng notifikasi, serta kendali keluar bagi pengguna yang sudah masuk. Lonceng SHALL terpisah dari tautan menu navbar. Setiap tautan dan kendali pada navbar SHALL menuju tujuan yang benar-benar ada. Brand navbar SHALL memakai logo rumah.

#### Scenario: Tamu melihat tautan masuk dan daftar

- **WHEN** pengunjung yang belum masuk membuka halaman landing
- **THEN** navbar memuat tautan menuju halaman masuk dan halaman daftar, tidak memuat kendali keluar, dan tidak memuat lonceng notifikasi

#### Scenario: Pengguna masuk melihat akunnya

- **WHEN** pengguna yang sudah masuk membuka halaman landing
- **THEN** navbar memuat nama atau identitas akun, lonceng notifikasi, serta kendali keluar, dan tidak memuat tautan masuk atau daftar

#### Scenario: Menu pengguna memuat Notifikasi

- **WHEN** Customer membuka menu pengguna pada navbar landing
- **THEN** menu memuat item "Notifikasi" yang menuju `/notifications`

#### Scenario: Kendali keluar berfungsi

- **WHEN** pengguna yang sudah masuk menekan kendali keluar pada navbar landing
- **THEN** sesinya berakhir dan pengguna kembali ke halaman landing sebagai tamu

#### Scenario: Tidak ada tautan tanpa tujuan

- **WHEN** halaman landing dirender
- **THEN** setiap tautan dan tombol menuju rute yang ada atau bagian halaman yang ada, dan tidak ada kendali yang mengabaikan tekanannya

#### Scenario: Brand memakai logo rumah

- **WHEN** halaman landing dirender pada mode terang maupun gelap
- **THEN** brand menampilkan logo rumah, bukan logo Laravel

#### Scenario: Menu navbar publik tetap tiga

- **WHEN** Customer atau tamu membuka halaman landing
- **THEN** tautan menu navbar publik tetap Beranda, Cari Kost, dan Favorit, tanpa tautan Notifikasi sebagai menu keempat

### Requirement: Panel pencarian mengarah ke halaman pencarian

Halaman landing SHALL menampilkan panel pencarian aktif pada hero berisi isian lokasi dengan saran lokasi dan pilihan tipe kost. Kendali pengirim panel SHALL mengirim pengguna ke `/kosts` dengan lokasi terpilih dan tipe yang dipilih sebagai parameter, dan panel SHALL NOT menyatakan bahwa pencarian belum tersedia.

#### Scenario: Panel pencarian tampil

- **WHEN** halaman landing dirender
- **THEN** hero memuat isian lokasi yang menerima masukan dan pilihan tipe kost yang dapat dipilih, tanpa keterangan bahwa pencarian segera hadir

#### Scenario: Pengirim tidak dapat ditekan

- **WHEN** pengguna menekan kendali pengirim panel pencarian tanpa memilih lokasi maupun tipe
- **THEN** kendali berstatus aktif dan pengguna dibawa ke `/kosts` yang menampilkan hasil tanpa penyaringan lokasi dan tipe

#### Scenario: Masukan tidak menghilang tanpa penjelasan

- **WHEN** pengguna memilih saran lokasi dan tipe kost lalu menekan kendali pengirim
- **THEN** pengguna dibawa ke `/kosts` dengan parameter lokasi dan tipe tersebut, dan halaman itu menampilkan hasil yang sudah tersaring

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

### Requirement: Daftar kost kosong disembunyikan, bukan diisi contoh

Halaman landing SHALL menyembunyikan daftar kost terbaru ketika tidak ada kost yang memenuhi syarat tampil publik. Halaman SHALL NOT menampilkan nama kost, harga, jumlah kamar, atau foto kost yang tidak berasal dari basis data.

#### Scenario: Belum ada kost yang disetujui

- **WHEN** belum ada satu pun kost yang memenuhi syarat tampil publik
- **THEN** daftar kost terbaru tidak dirender, dan halaman tetap menampilkan hero, bagian lokasi populer, serta footer tanpa galat

#### Scenario: Tidak ada data kost contoh

- **WHEN** halaman landing dirender
- **THEN** tidak ada kost, harga, atau jumlah kamar yang ditampilkan selain yang berasal dari basis data

### Requirement: Lokasi populer adalah daftar kota tetap

Bagian lokasi populer SHALL merender tujuh kota Indonesia yang tetap: Jakarta, Bandung, Yogyakarta, Bali, Surabaya, Medan, dan Semarang. Daftar ini SHALL NOT bergantung pada kota mana yang dimiliki kost pada daftar terbaru, dan kartu kota SHALL NOT menampilkan jumlah kost. Setiap kartu SHALL menampilkan foto dari `public/images/landing/city-<slug>.webp` dan nama kota sebagai label.

Karena bagian ini adalah navigasi editorial, bukan klaim inventaris, ia SHALL tetap dirender ketika daftar kost terbaru kosong.

#### Scenario: Kota tetap tampil walau tidak ada kost di kota itu

- **WHEN** daftar kost terbaru hanya memuat kost di Jatinangor
- **THEN** bagian lokasi populer tetap menampilkan tujuh kota tetap, dan Jatinangor tidak termasuk di dalamnya

#### Scenario: Kota tetap tampil tanpa kost yang disetujui

- **WHEN** belum ada kost yang memenuhi syarat tampil publik
- **THEN** ketujuh kartu kota tetap dirender dengan foto dan namanya

#### Scenario: Tidak ada angka yang dikarang

- **WHEN** sebuah kartu kota dirender
- **THEN** kartu tidak menampilkan jumlah kost, harga, atau klaim ketersediaan

### Requirement: Tautan bagian hanya menuju bagian yang dirender

Navbar landing SHALL menampilkan tautan bagian halaman ("Beranda", "Cari Kost", "Rekomendasi", dan "Lokasi") yang menunjuk anchor, dan SHALL NOT merender tautan ke bagian yang tidak dirender pada kunjungan tersebut.

#### Scenario: Bagian kost kosong menghilangkan tautannya

- **WHEN** tidak ada kost yang memenuhi syarat tampil publik
- **THEN** navbar tidak memuat tautan ke bagian rekomendasi, tetapi tetap memuat tautan ke bagian lokasi populer

### Requirement: Tema mengikuti preferensi aplikasi

Halaman landing SHALL memakai preferensi tampilan aplikasi yang tersimpan, bukan preferensi tersendiri, sehingga pergantian mode terang atau gelap pada landing berlaku pada halaman aplikasi lain dan sebaliknya.

#### Scenario: Perubahan tema berlaku lintas halaman

- **WHEN** pengguna mengganti mode tampilan dari halaman landing lalu membuka halaman aplikasi lain
- **THEN** halaman aplikasi lain memakai mode tampilan yang sama

### Requirement: Halaman landing memenuhi struktur dokumen dan aksesibilitas dasar

Halaman landing SHALL memiliki satu judul tingkat pertama, elemen `header`, `nav`, `main`, dan `footer`, atribut `lang` bernilai `id`, judul dokumen yang unik, tautan lompat ke konten utama sebagai sasaran fokus pertama, serta seluruh gambar dengan atribut `alt` dan ruang yang dipesan agar tata letak tidak bergeser saat gambar dimuat. Footer SHALL menampilkan copyright 2026 AYGKOS.

#### Scenario: Pengguna keyboard melewati navigasi

- **WHEN** pengguna keyboard menekan `Tab` pertama kali pada halaman landing
- **THEN** sasaran fokus berpindah ke tautan lompat ke konten utama

#### Scenario: Judul dokumen unik

- **WHEN** halaman landing dibuka
- **THEN** judul dokumen memuat nama AYGKOS dan bukan judul bawaan templat

#### Scenario: Copyright terbaca di footer

- **WHEN** halaman landing dirender
- **THEN** footer menampilkan teks copyright 2026 AYGKOS

### Requirement: Kartu kota menuju pencarian kota tersebut

Seluruh permukaan kartu kota SHALL menjadi satu tautan ke `/kosts` dengan parameter `kota` bernilai nama kota kartu tersebut, pada setiap keadaan daftar rekomendasi. Tautan SHALL memiliki nama aksesibel yang menyebut nama kotanya dan tujuan pencarian, serta kartu SHALL NOT menampilkan jumlah kost, harga, atau klaim ketersediaan.

#### Scenario: Klik kartu kota membuka pencarian tersaring kota

- **WHEN** pengguna menekan kartu Bandung
- **THEN** pengguna dibawa ke `/kosts?kota=Bandung` dan hasil tersaring hanya memuat kost yang kotanya tepat Bandung

#### Scenario: Tanpa rekomendasi kartu tetap tautan

- **WHEN** daftar kost terbaru kosong dan pengguna menekan kartu kota mana pun
- **THEN** pengguna tetap dibawa ke halaman pencarian dengan parameter `kota` kartu tersebut, yang menampilkan keadaan kosong tanpa galat bila tidak ada hasil

#### Scenario: Tidak ada angka yang dikarang

- **WHEN** sebuah kartu kota dirender
- **THEN** kartu tidak menampilkan jumlah kost, harga, atau klaim ketersediaan

#### Scenario: Hover menandai kartu dengan jingga

- **WHEN** penunjuk berada di atas kartu kota pada mode terang
- **THEN** bingkai kartu dan lingkaran panah berwarna `--brand-ember` dengan ikon `ink`

#### Scenario: Hover mengikuti tema gelap

- **WHEN** penunjuk berada di atas kartu kota pada mode gelap
- **THEN** bingkai dan lingkaran panah memakai `--brand-ember` versi gelap dengan ikon `canvas`
