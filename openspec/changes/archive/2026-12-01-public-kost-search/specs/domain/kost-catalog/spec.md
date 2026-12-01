# Spec Delta

## MODIFIED Requirements

### Requirement: Hasil pencarian menampilkan satu kartu per kost

Setiap hasil pencarian SHALL berupa satu kartu per kost, bukan per tipe kamar. Kartu SHALL memuat foto utama, nama, kota, tipe kost, harga mulai dari tipe kamar aktif termurah, dan jumlah kamar tersedia sebagai penjumlahan `available_rooms` seluruh tipe kamar aktif. Filter rentang harga SHALL menyaring berdasarkan harga mulai kost, bukan keberadaan salah satu tipe kamar di dalam rentang.

#### Scenario: Harga mulai diambil dari tipe termurah yang aktif

- **WHEN** sebuah kost memiliki tipe aktif berharga 700000 dan 1200000 serta satu tipe nonaktif berharga 500000
- **THEN** kartu menampilkan harga mulai 700000

#### Scenario: Tipe kamar nonaktif tidak dihitung

- **WHEN** sebuah kost memiliki tipe aktif dengan `available_rooms` 2 dan tipe nonaktif dengan `available_rooms` 5
- **THEN** kartu menampilkan 2 kamar tersedia

#### Scenario: Kost tanpa tipe kamar aktif tidak tampil

- **WHEN** sebuah kost berstatus `disetujui` tidak memiliki satu pun tipe kamar aktif
- **THEN** kost tersebut tidak muncul pada hasil pencarian

#### Scenario: Filter ketersediaan menyaring kost bukan tipe

- **WHEN** pengguna mengaktifkan filter ketersediaan kamar
- **THEN** hasil hanya memuat kost yang memiliki minimal satu tipe kamar aktif dengan `available_rooms` lebih besar dari nol, dan setiap hasil tetap satu kartu per kost

#### Scenario: Filter harga memakai harga tipe kamar terkait

- **WHEN** pengguna memfilter rentang harga 500000 sampai 1000000 dan sebuah kost memiliki tipe aktif berharga 450000 dan 1200000
- **THEN** kost tersebut tidak muncul pada hasil karena harga mulai dari tipe kamar aktif termurahnya, 450000, berada di bawah rentang

#### Scenario: Filter harga mencakup harga mulai di batas rentang

- **WHEN** pengguna memfilter rentang harga 500000 sampai 1000000 dan sebuah kost memiliki tipe aktif berharga 500000 dan 1200000
- **THEN** kost tersebut muncul pada hasil dengan harga mulai 500000