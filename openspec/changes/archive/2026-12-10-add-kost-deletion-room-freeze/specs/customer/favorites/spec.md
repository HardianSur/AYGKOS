# Spec Delta

## MODIFIED Requirements

### Requirement: Status ketersediaan ditentukan oleh tipe kamar dan kost

Status SHALL bernilai `tersedia` ketika tipe kamar `aktif`, `available_rooms` lebih besar dari nol, dan kost publik. Status SHALL bernilai `penuh` ketika tipe kamar `aktif` dan kost publik tetapi `available_rooms` nol. Status SHALL bernilai `tidak tersedia` ketika tipe kamar berstatus selain `aktif` termasuk `ditangguhkan`, tipe kamar terhapus lunak, kost tidak publik atau terhapus lunak, atau pemilik nonaktif.

#### Scenario: Tipe kamar penuh tetap tampil

- **WHEN** tipe kamar favorit berstatus `aktif` dengan `available_rooms` nol dan kostnya publik
- **THEN** baris tampil dengan status `penuh`, dapat dibuka ke detail kost, dan aksi mengajukan sewa tidak tersedia

#### Scenario: Tipe kamar nonaktif tetap tampil sebagai tidak tersedia

- **WHEN** tipe kamar favorit dinonaktifkan Pemilik Kost
- **THEN** baris tetap tampil dengan status `tidak tersedia` dan hanya dapat dihapus dari favorit

#### Scenario: Tipe kamar ditangguhkan tampil sebagai tidak tersedia

- **WHEN** tipe kamar favorit dibekukan menjadi `ditangguhkan` karena kostnya menunggu keputusan permintaan hapus
- **THEN** baris tetap tampil dengan status `tidak tersedia` dan tidak dihitung sebagai kamar tersedia

#### Scenario: Kost yang berhenti publik menandai favorit tidak tersedia

- **WHEN** kost favorit ditangguhkan, dinonaktifkan, dihapus lunak, atau pemiliknya dinonaktifkan Admin
- **THEN** seluruh favorit pada kost tersebut tampil dengan status `tidak tersedia`

#### Scenario: Favorit kembali tersedia tanpa aksi Customer

- **WHEN** tipe kamar yang sebelumnya `penuh` atau `tidak tersedia` kembali aktif dan memiliki kamar tersedia pada kost publik
- **THEN** baris favorit yang sama tampil dengan status `tersedia` tanpa perlu difavoritkan ulang
