# Spec Delta

## ADDED Requirements

### Requirement: Filter kota exact match

Halaman pencarian SHALL menerima parameter `kota` dan hanya menampilkan kost yang nilai `kosts.city`-nya sama persis dengan nilai tersebut. Filter kota SHALL digabung dengan filter lain yang aktif, dan pilihan kota SHALL tetap terpakai pada tautan paginasi serta bertahan saat pengguna mengubah filter lain.

#### Scenario: Kota menyaring hasil

- **WHEN** pengguna membuka `/kosts?kota=Bandung` dan ada kost ber-kota `Bandung` serta `Kabupaten Bandung`
- **THEN** hasil hanya memuat kost dengan nilai kota `Bandung`

#### Scenario: Kota tetap terpakai saat filter lain berubah

- **WHEN** pengguna membuka hasil ber-filter `kota=Bandung`, lalu menyalakan filter ketersediaan
- **THEN** hasil tetap dibatasi ke kota `Bandung` dan parameter `kota` masih ada pada tautan halaman

#### Scenario: Kota tanpa hasil

- **WHEN** pengguna membuka filter kota yang tidak cocok dengan kost publik mana pun
- **THEN** halaman menampilkan keadaan kosong tanpa galat

#### Scenario: Nilai kota kosong

- **WHEN** permintaan membawa `kota` berisi string kosong
- **THEN** filter kota diabaikan dan hasil tidak dibatasi kota