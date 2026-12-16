# Spec Delta

## ADDED Requirements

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

## MODIFIED Requirements

### Requirement: Navbar menyesuaikan status masuk

Navbar landing SHALL menampilkan tautan masuk dan daftar bagi pengunjung yang belum masuk, dan SHALL menampilkan identitas akun beserta kendali keluar bagi pengguna yang sudah masuk. Setiap tautan dan kendali pada navbar SHALL menuju tujuan yang benar-benar ada. Brand navbar SHALL memakai logo rumah.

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

#### Scenario: Brand memakai logo rumah

- **WHEN** halaman landing dirender pada mode terang maupun gelap
- **THEN** brand menampilkan logo rumah, bukan logo Laravel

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

## REMOVED Requirements

### Requirement: Hero menampilkan ringkasan data nyata

**Reason**: Angka "Kost tampil" dan "Kota" dihitung dari daftar landing yang dibatasi enam kost, sehingga terbaca sebagai total platform padahal hanya sampel. Card menyesatkan dan slotnya dipakai lebih baik oleh tata letak foto.
**Migration**: Hero tidak lagi menampilkan ringkasan statistik dalam bentuk apa pun; jumlah kost dan kota tetap dapat dilihat pengguna dari hasil pencarian, tanpa perubahan pada data yang dikirim controller selain penghapusan prop `cityCount` yang tidak terpakai.

### Requirement: Kartu kota menuju tujuan yang benar-benar ada

**Reason**: Requirement lama mengikat kartu kota ke anchor `#rekomendasi` dan melarangnya menyiratkan penyaringan pencarian. Perilaku itu diganti requirement baru "Kartu kota menuju pencarian kota tersebut" yang menautkan kartu ke `/kosts?kota=<nama>` pada semua keadaan.
**Migration**: Perilaku hover dan tanpa-angka dipertahankan pada requirement baru; `hasRecommendations` pada `LandingCities` dihapus dan setiap kartu menjadi tautan pencarian kota.
