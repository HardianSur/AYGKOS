# Spec Delta

## ADDED Requirements

### Requirement: Pemilik Kost dapat mengubah kamar tersedia langsung dari daftar tipe kamar

Daftar tipe kamar SHALL menampilkan tombol aksi cepat untuk mengubah jumlah kamar tersedia pada setiap tipe kamar yang tidak dibekukan, termasuk tipe kamar dengan `available_rooms` bernilai `0`. Aksi cepat SHALL membuka dialog berisi satu isian `available_rooms` dan menyimpan perubahan tanpa mengubah data tipe kamar lainnya.

#### Scenario: Tombol aksi cepat tampil pada kartu tipe kamar

- **WHEN** Pemilik Kost membuka daftar tipe kamar pada kost yang tidak dibekukan
- **THEN** setiap kartu tipe kamar yang tidak dibekukan menampilkan tombol aksi cepat kamar tersedia, termasuk kartu dengan `available_rooms` bernilai `0`

#### Scenario: Simpan kamar tersedia lewat dialog

- **WHEN** Pemilik Kost membuka dialog aksi cepat, mengisi kamar tersedia dengan nilai valid, lalu menyimpan
- **THEN** nilai `available_rooms` tersimpan dan pesan berhasil ditampilkan tanpa mengubah data lain pada tipe kamar

#### Scenario: Nilai kamar tersedia melebihi total kamar ditolak

- **WHEN** Pemilik Kost menyimpan kamar tersedia dengan nilai lebih besar dari `total_rooms`
- **THEN** permintaan ditolak dengan galat validasi dan nilai `available_rooms` tidak berubah

#### Scenario: Nilai kamar tersedia negatif atau bukan bilangan bulat ditolak

- **WHEN** Pemilik Kost mengirim kamar tersedia bernilai negatif, desimal, atau bukan angka
- **THEN** permintaan ditolak dengan galat validasi dan nilai `available_rooms` tidak berubah

#### Scenario: Pemilik lain tidak dapat mengubah kamar tersedia

- **WHEN** Pemilik Kost mengirim perubahan kamar tersedia untuk tipe kamar pada kost yang bukan miliknya
- **THEN** permintaan ditolak dengan status 403 dan nilai `available_rooms` tidak berubah

#### Scenario: Perubahan kamar tersedia ditolak saat kost dibekukan

- **WHEN** Pemilik Kost mencoba mengubah kamar tersedia pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak, tombol aksi cepat tidak ditampilkan, dan nilai `available_rooms` tidak berubah
