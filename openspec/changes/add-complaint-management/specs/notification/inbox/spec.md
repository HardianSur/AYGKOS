# Spec Delta

## ADDED Requirements

### Requirement: Tanggapan aduan menghasilkan notifikasi bagi pengadu

Ketika Admin menyimpan tanggapan atas sebuah aduan, sistem SHALL menulis satu baris `notifications` bagi pengadu dengan jenis `aduan_diperbarui`, pesan yang menyebut judul aduan dan status barunya, rujukan jenis `complaint` beserta identitas aduan, dan `read_at` kosong. Notifikasi SHALL hanya ditulis bagi pengadu, bukan bagi Admin atau pengguna lain.

#### Scenario: Notifikasi tanggapan tercatat

- **WHEN** Admin menanggapi sebuah aduan berstatus `baru` menjadi `diproses`
- **THEN** satu notifikasi baru tercatat bagi pengadu dengan jenis `aduan_diperbarui`

#### Scenario: Pesan menyebut judul dan status

- **WHEN** notifikasi tanggapan dibuat untuk aduan berjudul "Kost tidak sesuai foto" dengan status `selesai`
- **THEN** pesan notifikasi memuat judul aduan dan status `selesai`

#### Scenario: Notifikasi merujuk aduan

- **WHEN** notifikasi tanggapan dibuat
- **THEN** `reference_type` bernilai `complaint` dan `reference_id` bernilai identitas aduan tersebut

#### Scenario: Notifikasi belum dibaca saat dibuat

- **WHEN** notifikasi tanggapan baru tercatat
- **THEN** `read_at` pada baris tersebut kosong

## MODIFIED Requirements

### Requirement: Membuka satu notifikasi menandainya dibaca lalu mengarahkan ke rujukannya

Membuka satu notifikasi SHALL mengisi `read_at` notifikasi tersebut lalu mengarahkan ke halaman rujukannya. Notifikasi berkaitan kost SHALL mengarahkan ke daftar kost milik Pemilik Kost, notifikasi berkaitan aduan SHALL mengarahkan ke detail aduan milik pengadu, dan notifikasi tanpa rujukan SHALL kembali ke halaman notifikasi. Permintaan menandai notifikasi milik pengguna lain SHALL ditolak dan SHALL NOT mengubah `read_at` notifikasi tersebut.

#### Scenario: Menandai notifikasi sendiri

- **WHEN** pengguna membuka sebuah notifikasi belum dibaca miliknya
- **THEN** `read_at` notifikasi itu terisi dan halaman berpindah ke rujukannya

#### Scenario: Notifikasi kost mengarah ke daftar kost

- **WHEN** pengguna membuka notifikasi yang merujuk sebuah kost
- **THEN** halaman berpindah ke daftar kost miliknya

#### Scenario: Notifikasi aduan mengarah ke detail aduan

- **WHEN** pengguna membuka notifikasi yang merujuk sebuah aduan miliknya
- **THEN** halaman berpindah ke detail aduan tersebut

#### Scenario: Notifikasi tanpa rujukan

- **WHEN** pengguna membuka notifikasi yang tidak merujuk apa pun
- **THEN** `read_at` terisi dan halaman kembali ke daftar notifikasi

#### Scenario: Menandai notifikasi pengguna lain ditolak

- **WHEN** pengguna meminta penandaan atas notifikasi milik pengguna lain
- **THEN** permintaan dijawab dengan galat dan `read_at` notifikasi tersebut tetap kosong

#### Scenario: Notifikasi yang sudah dibaca tidak berubah waktunya

- **WHEN** pengguna membuka notifikasi yang `read_at`-nya sudah terisi
- **THEN** `read_at` yang lama dipertahankan dan halaman tetap berpindah ke rujukannya