# Spec Delta

## MODIFIED Requirements

### Requirement: Pengajuan aduan dari halaman detail tipe kamar

Halaman detail tipe kamar SHALL menampilkan tombol **Laporkan** bagi pengguna yang berhak mengajukan aduan. Tombol SHALL membuka formulir aduan dengan kost dan tipe kamar terisi dan terkunci, kategori `laporan_kost` terpilih. Guest yang menekan tombol SHALL melihat dialog login yang tautannya membawa parameter `redirect` kembali ke detail tipe kamar, bukan langsung diarahkan ke halaman masuk.

#### Scenario: Customer menekan Laporkan

- **WHEN** Customer terverifikasi menekan tombol Laporkan pada detail tipe kamar
- **THEN** formulir aduan terbuka dengan kost dan tipe kamar terkunci serta kategori `laporan_kost` terpilih

#### Scenario: Guest menekan Laporkan

- **WHEN** Guest menekan tombol Laporkan pada detail tipe kamar
- **THEN** dialog login ditampilkan dan Guest tidak langsung diarahkan ke halaman masuk

#### Scenario: Guest masuk dari dialog Laporkan

- **WHEN** Guest memilih tautan masuk pada dialog login Laporkan lalu menyelesaikan login
- **THEN** ia dikembalikan ke detail tipe kamar asal

#### Scenario: Jalur umum tetap tersedia

- **WHEN** pengguna membuka `/complaints/create` tanpa konteks tipe kamar
- **THEN** formulir tetap menyediakan pilihan kost untuk kategori `laporan_kost`
