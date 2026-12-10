# Spec Delta

## ADDED Requirements

### Requirement: Pengajuan kost menghasilkan notifikasi bagi Admin

Ketika kost diajukan atau diajukan ulang, sistem SHALL menulis satu baris `notifications` bagi setiap Admin aktif dengan jenis `pengajuan_kost`, pesan yang menyebut nama kost dan bahwa kost menunggu verifikasi, rujukan jenis `kost` beserta identitas kost, dan `read_at` kosong. Notifikasi SHALL NOT ditulis bagi Pemilik Kost atau peran lain.

#### Scenario: Pengajuan baru memberi tahu Admin

- **WHEN** Pemilik Kost mengajukan kost baru
- **THEN** setiap Admin aktif menerima satu notifikasi `pengajuan_kost`

#### Scenario: Pengajuan ulang memberi tahu Admin

- **WHEN** Pemilik Kost mengajukan ulang kost berstatus `ditolak`
- **THEN** setiap Admin aktif menerima satu notifikasi `pengajuan_kost` untuk kost tersebut

#### Scenario: Pemilik tidak menerima notifikasi pengajuan

- **WHEN** kost baru diajukan
- **THEN** tidak ada notifikasi pengajuan yang ditulis bagi pemilik kost tersebut

#### Scenario: Admin nonaktif tidak menerima

- **WHEN** sebuah kost diajukan sementara ada Admin yang akunnya nonaktif
- **THEN** Admin nonaktif tersebut tidak menerima notifikasi

### Requirement: Permintaan hapus kost menghasilkan notifikasi bagi Admin

Ketika Pemilik Kost mengajukan permintaan hapus, sistem SHALL menulis satu baris `notifications` bagi setiap Admin aktif dengan jenis `permintaan_hapus_kost`, pesan yang menyebut nama kost beserta alasannya bila ada, rujukan jenis `kost`, dan `read_at` kosong.

#### Scenario: Admin menerima permintaan hapus

- **WHEN** Pemilik Kost mengajukan permintaan hapus sebuah kost
- **THEN** setiap Admin aktif menerima satu notifikasi `permintaan_hapus_kost`

#### Scenario: Pesan memuat alasan

- **WHEN** permintaan hapus diajukan dengan alasan
- **THEN** pesan notifikasi memuat alasan tersebut

#### Scenario: Permintaan tanpa alasan tetap memberi tahu

- **WHEN** permintaan hapus diajukan tanpa alasan
- **THEN** notifikasi tetap ditulis dengan pesan yang menyebut nama kost

### Requirement: Keputusan permintaan hapus menghasilkan notifikasi bagi Pemilik Kost

Ketika Admin memutuskan permintaan hapus, sistem SHALL menulis satu baris `notifications` bagi Pemilik Kost pemilik kost tersebut dengan rujukan jenis `kost`, `read_at` kosong, dan jenis `kost_dihapus` untuk persetujuan atau `permintaan_hapus_ditolak` untuk penolakan. Pesan penolakan SHALL memuat alasan Admin.

#### Scenario: Persetujuan memberi tahu pemilik

- **WHEN** Admin menyetujui permintaan hapus
- **THEN** pemilik kost menerima notifikasi `kost_dihapus` yang menyebut nama kost

#### Scenario: Penolakan memberi tahu pemilik

- **WHEN** Admin menolak permintaan hapus dengan alasan
- **THEN** pemilik kost menerima notifikasi `permintaan_hapus_ditolak` yang memuat alasan tersebut

#### Scenario: Keputusan tidak dikirim ke Admin lain

- **WHEN** Admin memutuskan permintaan hapus
- **THEN** notifikasi keputusan hanya ditulis bagi pemilik kost, bukan bagi Admin

## MODIFIED Requirements

### Requirement: Membuka satu notifikasi menandainya dibaca lalu mengarahkan ke rujukannya

Membuka satu notifikasi SHALL mengisi `read_at` notifikasi tersebut lalu mengarahkan ke halaman rujukannya. Notifikasi berkaitan kost SHALL mengarahkan Admin ke halaman detail verifikasi dan Pemilik Kost ke daftar kost miliknya; notifikasi tanpa rujukan SHALL kembali ke halaman notifikasi. Permintaan menandai notifikasi milik pengguna lain SHALL ditolak dan SHALL NOT mengubah `read_at` notifikasi tersebut.

#### Scenario: Menandai notifikasi sendiri

- **WHEN** pengguna membuka sebuah notifikasi belum dibaca miliknya
- **THEN** `read_at` notifikasi itu terisi dan halaman berpindah ke rujukannya

#### Scenario: Notifikasi kost mengarah ke daftar kost

- **WHEN** Pemilik Kost membuka notifikasi yang merujuk sebuah kost
- **THEN** halaman berpindah ke daftar kost miliknya

#### Scenario: Notifikasi aduan mengarah ke detail aduan

- **WHEN** pengguna membuka notifikasi yang merujuk sebuah aduan miliknya
- **THEN** halaman berpindah ke detail aduan tersebut

#### Scenario: Notifikasi kost mengarah ke detail verifikasi Admin

- **WHEN** Admin membuka notifikasi yang merujuk sebuah kost
- **THEN** halaman berpindah ke detail verifikasi kost tersebut

#### Scenario: Notifikasi tanpa rujukan

- **WHEN** pengguna membuka notifikasi yang tidak merujuk apa pun
- **THEN** `read_at` terisi dan halaman kembali ke daftar notifikasi

#### Scenario: Menandai notifikasi pengguna lain ditolak

- **WHEN** pengguna meminta penandaan atas notifikasi milik pengguna lain
- **THEN** permintaan dijawab dengan galat dan `read_at` notifikasi tersebut tetap kosong

#### Scenario: Notifikasi yang sudah dibaca tidak berubah waktunya

- **WHEN** pengguna membuka notifikasi yang `read_at`-nya sudah terisi
- **THEN** `read_at` yang lama dipertahankan dan halaman tetap berpindah ke rujukannya
