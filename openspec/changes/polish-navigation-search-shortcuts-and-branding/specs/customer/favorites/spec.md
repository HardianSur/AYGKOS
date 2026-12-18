# Spec Delta

## MODIFIED Requirements

### Requirement: Guest diarahkan ke login sebelum memfavoritkan

Guest yang memilih aksi favorit pada halaman detail kost SHALL melihat dialog yang meminta login terlebih dahulu, dengan tautan masuk yang membawa parameter `redirect` kembali ke halaman detail kost asal. Setelah berhasil login, Guest SHALL dikembalikan ke halaman detail kost asal. Tidak ada favorit yang tersimpan sebelum Customer terautentikasi.

#### Scenario: Guest memilih favorit

- **WHEN** Guest memilih aksi favorit pada halaman detail kost
- **THEN** dialog login ditampilkan, Guest tidak langsung diarahkan ke halaman login, dan tidak ada baris favorit yang tersimpan

#### Scenario: Tautan masuk membawa tujuan kembali

- **WHEN** Guest memilih tautan masuk pada dialog login favorit
- **THEN** halaman login dibuka dengan parameter `redirect` menuju detail kost asal

#### Scenario: Setelah login kembali ke detail kost

- **WHEN** Guest menyelesaikan login setelah memilih aksi favorit
- **THEN** ia dikembalikan ke halaman detail kost yang sama dan dapat memilih favorit lagi

#### Scenario: Guest memilih favorit pada tipe kamar lain

- **WHEN** Guest memilih aksi favorit pada bagian tipe kamar lain di halaman detail kost
- **THEN** dialog login yang sama ditampilkan tanpa menyimpan favorit
