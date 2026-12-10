# Spec Delta

## MODIFIED Requirements

### Requirement: Kost dibekukan selama permintaan hapus menunggu

Selama permintaan hapus belum diputuskan, kost SHALL NOT dapat diubah, dinonaktifkan, diaktifkan, diajukan ulang, atau dimintakan hapus lagi. Seluruh tipe kamar belum terhapus pada kost tersebut SHALL dibekukan berstatus `ditangguhkan` dengan status sebelumnya disimpan, dan pengelolaan tipe kamar SHALL ditolak. Pemilik Kost SHALL dapat membatalkan permintaan tersebut, dan pembatalan SHALL mengembalikan setiap tipe kamar ke status sebelumnya.

#### Scenario: Ubah kost ditolak saat menunggu

- **WHEN** Pemilik Kost mengirim perubahan pada kost yang permintaan hapusnya menunggu
- **THEN** perubahan ditolak dan data kost tidak berubah

#### Scenario: Permintaan kedua ditolak

- **WHEN** Pemilik Kost mengajukan permintaan hapus kedua pada kost yang sama
- **THEN** permintaan ditolak dan permintaan pertama tetap berlaku

#### Scenario: Permintaan dibatalkan pemilik

- **WHEN** Pemilik Kost membatalkan permintaan hapusnya
- **THEN** penanda permintaan hilang, setiap tipe kamar kembali ke status sebelumnya, dan kost dapat dikelola kembali

#### Scenario: Tipe kamar dibekukan saat menunggu

- **WHEN** Pemilik Kost mengajukan permintaan hapus
- **THEN** seluruh tipe kamar kost tersebut berstatus `ditangguhkan` dan tidak dapat ditambah, diubah, dihapus, atau diubah statusnya sampai permintaan diputuskan
