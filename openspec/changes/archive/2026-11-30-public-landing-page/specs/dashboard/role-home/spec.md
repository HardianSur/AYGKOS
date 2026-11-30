# Spec Delta

## MODIFIED Requirements

### Requirement: Kendali akses dashboard mengikuti peran

Halaman `/dashboard` SHALL tetap hanya dapat dibuka pengguna yang sudah masuk dan terverifikasi sesuai perannya. Tamu SHALL dialihkan ke halaman masuk, dan pengguna yang bukti verifikasinya belum terpenuhi SHALL dialihkan ke halaman verifikasi. Akun Customer yang terverifikasi SHALL dialihkan ke halaman landing di `/`, bukan ditampilkan halaman sapaan.

#### Scenario: Tamu membuka dashboard

- **WHEN** pengunjung yang belum masuk membuka `/dashboard`
- **THEN** pengguna dialihkan ke halaman masuk

#### Scenario: Pengguna terverifikasi membuka dashboard

- **WHEN** pengguna yang sudah masuk dan terverifikasi membuka `/dashboard`
- **THEN** permintaan dijawab tanpa galat dan konten sesuai perannya ditampilkan

#### Scenario: Customer dialihkan ke halaman landing

- **WHEN** akun Customer yang terverifikasi membuka `/dashboard`
- **THEN** pengguna dialihkan ke `/` dan halaman landing ditampilkan

## REMOVED Requirements

### Requirement: Customer melihat halaman sapaan sementara

**Reason**: Halaman sapaan hanya ada karena halaman pencarian kost belum dibangun. Halaman landing publik di `/` kini menjadi tujuan Customer, sehingga sapaan terpisah tidak lagi punya alasan dan menyembunyikan jalan menuju daftar kost.

**Migration**: Customer yang membuka `/dashboard` dialihkan ke `/`. Akses keluar akun tersedia pada navbar landing, sehingga kendali keluar di halaman sapaan tidak lagi diperlukan. Tidak ada tes atau klien lain yang boleh mengandalkan komponen `home` sebagai tujuan Customer.