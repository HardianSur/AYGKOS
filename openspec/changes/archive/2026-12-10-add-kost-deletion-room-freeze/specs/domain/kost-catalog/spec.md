# Spec Delta

## MODIFIED Requirements

### Requirement: Hanya kost disetujui milik akun aktif yang tampil kepada publik

Kost SHALL tampil kepada publik hanya ketika berstatus `disetujui`, belum dihapus secara lunak, dan pemiliknya berstatus aktif. Setiap tipe kamar SHALL tampil hanya ketika berstatus `aktif`; tipe kamar berstatus `nonaktif` atau `ditangguhkan` SHALL NOT tampil pada daftar publik maupun halaman detail. Kost berstatus lain SHALL tetap tersimpan dan tetap dapat dikelola pemiliknya.

#### Scenario: Kost menunggu verifikasi tidak tampil

- **WHEN** kost berstatus `menunggu_verifikasi` dicari melalui daftar publik
- **THEN** kost tersebut tidak muncul pada hasil

#### Scenario: Kost milik akun nonaktif hilang dari daftar publik

- **WHEN** akun pemilik sebuah kost dinonaktifkan Admin
- **THEN** kost miliknya tidak muncul pada daftar publik meskipun statusnya `disetujui`, dan data kost tidak berubah

#### Scenario: Kost disetujui milik akun aktif tampil

- **WHEN** kost berstatus `disetujui` dimiliki akun aktif dan belum dihapus
- **THEN** kost tersebut muncul pada daftar publik

#### Scenario: Tipe kamar nonaktif tidak tampil

- **WHEN** kost berstatus `disetujui` memiliki satu tipe kamar berstatus `nonaktif`
- **THEN** tipe kamar tersebut tidak tampil pada halaman detail maupun dihitung pada jumlah kamar tersedia

#### Scenario: Tipe kamar ditangguhkan tidak tampil

- **WHEN** sebuah kost sedang menunggu keputusan permintaan hapus sehingga tipe kamarnya berstatus `ditangguhkan`
- **THEN** tipe kamar tersebut tidak tampil pada daftar publik maupun halaman detail dan tidak dihitung sebagai kamar tersedia, sehingga kost tanpa tipe kamar aktif tidak muncul pada pencarian

### Requirement: Tipe kamar menyimpan nama, harga, dan ketersediaan

Setiap baris `room_types` SHALL menyimpan `kost_id`, `name` unik per kost di antara baris belum dihapus, `price_per_month`, `total_rooms`, `available_rooms`, `notes` opsional, `status`, dan `status_before_freeze` opsional. `status` SHALL `aktif`, `nonaktif`, atau `ditangguhkan` (awal `nonaktif`); `ditangguhkan` hanya ditulis sistem saat pembekuan. `available_rooms` SHALL NOT melebihi `total_rooms`; `total_rooms` SHALL lebih dari nol. Nama tipe terhapus lunak bebas dipakai lagi.

#### Scenario: Tipe kamar baru berstatus nonaktif

- **WHEN** sebuah tipe kamar dibuat tanpa menyebut status
- **THEN** `status` bernilai `nonaktif`

#### Scenario: Status sebelumnya tersimpan saat beku

- **WHEN** sistem membekukan tipe kamar berstatus `aktif`
- **THEN** `status` menjadi `ditangguhkan` dan `status_before_freeze` berisi `aktif`

#### Scenario: Nama tipe kamar boleh sama pada kost berbeda

- **WHEN** dua kost berbeda masing-masing memiliki tipe kamar bernama "AC"
- **THEN** kedua baris tersimpan tanpa melanggar aturan unik

#### Scenario: Nama tipe kamar terhapus dapat dipakai ulang

- **WHEN** tipe kamar bernama "AC" pada sebuah kost dihapus secara lunak lalu dibuat tipe kamar baru bernama "AC" pada kost yang sama
- **THEN** tipe kamar baru tersimpan tanpa melanggar aturan unik

#### Scenario: Ketersediaan melebihi jumlah kamar ditolak

- **WHEN** sebuah tipe kamar disimpan dengan `available_rooms` lebih besar dari `total_rooms`
- **THEN** basis data menolak penyisipan

#### Scenario: Harga tidak valid ditolak

- **WHEN** sebuah tipe kamar disimpan dengan `price_per_month` nol atau negatif
- **THEN** basis data menolak penyisipan
