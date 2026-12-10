# Spec Delta

## ADDED Requirements

### Requirement: Tipe kamar dibekukan saat permintaan hapus kost menunggu

Saat Pemilik Kost mencatat permintaan hapus, seluruh tipe kamar belum terhapus pada kost tersebut SHALL berubah menjadi `ditangguhkan` dalam transaksi yang sama dengan penulisan `deletion_requested_at`. Status sebelum beku SHALL disimpan per tipe kamar sehingga `aktif` dan `nonaktif` dapat dipulihkan persis. `ditangguhkan` SHALL NOT dapat dipilih Pemilik Kost melalui aksi status.

#### Scenario: Semua tipe kamar menjadi ditangguhkan

- **WHEN** Pemilik Kost mengajukan permintaan hapus pada kost yang memiliki dua tipe kamar `aktif` dan satu tipe kamar `nonaktif`
- **THEN** ketiga tipe kamar berstatus `ditangguhkan` dan status sebelumnya tersimpan pada masing-masing baris

#### Scenario: Pembatalan mengembalikan status persis

- **WHEN** Pemilik Kost membatalkan permintaan hapus yang sempat membekukan tipe kamar `aktif` dan `nonaktif`
- **THEN** tipe kamar yang semula `aktif` kembali `aktif`, yang semula `nonaktif` kembali `nonaktif`, dan status sebelum beku dikosongkan

#### Scenario: Penolakan Admin mengembalikan status persis

- **WHEN** Admin menolak permintaan hapus yang sempat membekukan tipe kamar
- **THEN** setiap tipe kamar kembali ke status sebelum beku dan status sebelum beku dikosongkan

#### Scenario: Persetujuan Admin menghapus tipe kamar

- **WHEN** Admin menyetujui permintaan hapus
- **THEN** kost dan seluruh tipe kamarnya terhapus permanen tanpa proses pengembalian status

#### Scenario: Kegagalan membekukan membatalkan permintaan

- **WHEN** satu langkah pembekuan tipe kamar gagal di tengah transaksi
- **THEN** penanda permintaan hapus dan seluruh perubahan status tipe kamar dibatalkan

### Requirement: Pengelolaan tipe kamar ditolak selama pembekuan

Selama `deletion_requested_at` pada kost terisi, backend SHALL menolak pembuatan, perubahan, penghapusan, dan perubahan status tipe kamar pada kost tersebut. Penolakan SHALL berlaku juga bila permintaan dikirim langsung tanpa melewati antarmuka. Halaman daftar tipe kamar SHALL tetap dapat dibuka untuk dilihat.

#### Scenario: Tambah tipe kamar ditolak

- **WHEN** Pemilik Kost mengirim formulir tipe kamar baru pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan tidak ada tipe kamar tersimpan

#### Scenario: Ubah tipe kamar ditolak

- **WHEN** Pemilik Kost mengirim perubahan tipe kamar pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan data tipe kamar tidak berubah

#### Scenario: Hapus tipe kamar ditolak

- **WHEN** Pemilik Kost meminta menghapus tipe kamar pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan tipe kamar tidak terhapus

#### Scenario: Ubah status tipe kamar ditolak

- **WHEN** Pemilik Kost mengirim status `aktif` atau `nonaktif` untuk tipe kamar pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan status tipe kamar tetap `ditangguhkan`

#### Scenario: Daftar tipe kamar tetap dapat dilihat

- **WHEN** Pemilik Kost membuka halaman daftar tipe kamar pada kost yang permintaan hapusnya menunggu
- **THEN** halaman tampil beserta tipe kamar berstatus `ditangguhkan` tanpa kendali tambah, ubah, hapus, atau aktif/nonaktif
