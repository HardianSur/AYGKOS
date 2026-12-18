# Spec Delta

## MODIFIED Requirements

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
