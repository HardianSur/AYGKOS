# Spec Delta

## MODIFIED Requirements

### Requirement: Penolakan memerlukan alasan dan mengembalikan kost

Menolak permintaan hapus SHALL mewajibkan alasan 10 sampai 500 karakter, menghapus penanda permintaan, menyimpan alasan penolakan, mengembalikan setiap tipe kamar ke status sebelum beku lalu mengosongkan status sebelum beku, dan mengembalikan kost ke keadaan dapat dikelola Pemilik Kost.

#### Scenario: Tolak dengan alasan

- **WHEN** Admin menolak permintaan hapus dengan alasan
- **THEN** penanda permintaan hilang, alasan penolakan tersimpan, dan kost tidak berubah statusnya

#### Scenario: Tolak tanpa alasan ditolak

- **WHEN** Admin menolak permintaan hapus tanpa mengisi alasan
- **THEN** permintaan ditolak dan permintaan hapus tetap menunggu

#### Scenario: Pemilik dapat mengelola kembali

- **WHEN** permintaan hapus ditolak Admin
- **THEN** Pemilik Kost dapat mengubah, menonaktifkan, atau mengajukan ulang kost sesuai statusnya

#### Scenario: Tipe kamar kembali ke status sebelumnya

- **WHEN** Admin menolak permintaan hapus pada kost yang tipe kamarnya dibekukan
- **THEN** setiap tipe kamar kembali ke status `aktif` atau `nonaktif` sebelum beku dan dapat dikelola kembali
