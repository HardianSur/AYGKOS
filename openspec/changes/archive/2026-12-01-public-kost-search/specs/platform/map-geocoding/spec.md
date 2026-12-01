# Spec Delta

## MODIFIED Requirements

### Requirement: Konversi lokasi menjadi koordinat

Sistem SHALL mengonversi masukan lokasi berupa nama tempat atau alamat menjadi pasangan koordinat lintang dan bujur sebelum menjalankan pencarian radius.

#### Scenario: Lokasi ditemukan

- **WHEN** pengguna memasukkan nama tempat yang dapat dikenali penyedia geocoding
- **THEN** sistem memperoleh koordinat dan menjalankan pencarian kost dalam radius maksimum terpilih dari koordinat tersebut

#### Scenario: Lokasi tidak ditemukan

- **WHEN** pengguna memasukkan teks yang tidak dapat dikonversi menjadi koordinat
- **THEN** sistem menampilkan pesan bahwa lokasi tidak ditemukan dan menampilkan hasil tanpa penyaringan radius

#### Scenario: Penyedia geocoding tidak tersedia

- **WHEN** permintaan ke penyedia geocoding gagal atau melewati batas waktu
- **THEN** sistem menampilkan pesan galat yang dapat dimengerti pengguna dan mencatat kegagalan pada log, tanpa menampilkan galat internal

### Requirement: Penyaringan radius

Sistem SHALL menampilkan hanya kost yang jaraknya tidak melebihi radius maksimum pilihan sebesar 1, 2, 3, 5, atau 10 km dengan radius bawaan 1 km dari koordinat lokasi terpilih, dan SHALL menghitung jarak tanpa memerlukan ekstensi basis data spasial.

#### Scenario: Hasil berada di dalam radius

- **WHEN** pencarian dijalankan untuk suatu lokasi dengan radius terpilih
- **THEN** setiap kost yang tampil memiliki jarak terhitung tidak lebih dari radius tersebut dari koordinat lokasi

#### Scenario: Tidak ada hasil dalam radius

- **WHEN** tidak ada kost yang memenuhi radius maupun filter lain
- **THEN** sistem menampilkan pesan informatif bahwa hasil kosong beserta saran memperluas kriteria

#### Scenario: Pengurutan berdasarkan jarak

- **WHEN** pengguna memilih urutan jarak terdekat pada pencarian berbasis lokasi
- **THEN** hasil diurutkan menaik berdasarkan jarak terhitung dan setiap kartu menampilkan jaraknya

#### Scenario: Pengurutan jarak tanpa lokasi

- **WHEN** pengguna memilih urutan jarak terdekat tanpa menentukan lokasi
- **THEN** pilihan tersebut tidak tersedia atau dinonaktifkan

### Requirement: Penandaan titik pada peta

Sistem SHALL menampilkan kost hasil pencarian sebagai titik pada peta, dan SHALL menampilkan ringkasan kost beserta tautan ke halaman detail ketika suatu titik dipilih. Peta SHALL memuat seluruh kost hasil filter, bukan hanya halaman daftar yang sedang tampil, dengan batas atas 200 titik.

#### Scenario: Peta menampilkan hasil

- **WHEN** pencarian menghasilkan satu atau lebih kost
- **THEN** peta menampilkan titik untuk setiap kost hasil filter beserta cakupan wilayah radius lokasi pencarian bila lokasi dipilih

#### Scenario: Lokasi pencarian ditandai berbeda

- **WHEN** peta menampilkan hasil pencarian dengan lokasi dipilih
- **THEN** lokasi pencarian ditandai penanda berbentuk cincin yang berbeda dari pin kost, beserta legenda yang menjelaskan kedua penanda

#### Scenario: Peta dan daftar berbeda cakupan

- **WHEN** pencarian menghasilkan 30 kost dan daftar kartu menampilkan 12 kost pada halaman pertama
- **THEN** peta tetap menampilkan 30 titik untuk seluruh hasil filter

#### Scenario: Jumlah titik melebihi batas

- **WHEN** pencarian menghasilkan lebih dari 200 kost
- **THEN** peta menampilkan 200 titik pertama menurut urutan yang berlaku dan memberi tahu pengguna bahwa jumlah titik dibatasi

#### Scenario: Titik dipilih

- **WHEN** pengguna memilih salah satu titik pada peta
- **THEN** sistem menampilkan ringkasan kost berupa nama, harga mulai dari, dan tautan menuju halaman detail

#### Scenario: Peta tanpa hasil

- **WHEN** pencarian tidak menghasilkan kost
- **THEN** peta tetap tampil pada lokasi pencarian tanpa titik kost