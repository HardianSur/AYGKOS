# Spec Delta

## ADDED Requirements

### Requirement: Daftar kost dapat disaring berdasarkan status

Halaman daftar kost milik Pemilik Kost SHALL menerima parameter `status` yang menyaring daftar ke satu status verifikasi yang dikenal. Nilai status yang tidak dikenal SHALL diabaikan sehingga daftar tanpa saringan tetap tampil, dan penyaringan SHALL tetap hanya memuat kost milik akun yang sedang masuk.

#### Scenario: Daftar disaring ke satu status

- **WHEN** Pemilik Kost membuka daftar kost dengan parameter `status` bernilai `ditolak`
- **THEN** hanya kost miliknya yang berstatus `ditolak` yang tampil

#### Scenario: Status tidak dikenal diabaikan

- **WHEN** daftar kost dibuka dengan parameter `status` bernilai di luar kelima status verifikasi
- **THEN** daftar tanpa saringan ditampilkan tanpa galat

#### Scenario: Saringan tidak membuka kost pemilik lain

- **WHEN** Pemilik Kost membuka daftar kost dengan parameter `status` yang cocok dengan kost milik pemilik lain
- **THEN** kost milik pemilik lain itu tidak tampil
