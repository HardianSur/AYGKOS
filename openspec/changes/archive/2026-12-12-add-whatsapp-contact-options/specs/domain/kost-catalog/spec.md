# Spec Delta

## MODIFIED Requirements

### Requirement: Tombol Hubungi Pemilik membuka draf WhatsApp

Halaman detail SHALL menampilkan tombol Hubungi Pemilik yang membuka `wa.me` dengan draf pesan terisi otomatis berisi nama lengkap Customer yang login, nama kost, nama tipe kamar, harga sewa per bulan, dan URL halaman detail tipe kamar. Halaman SHALL NOT menawarkan pilihan Ajukan Sewa atau tombol kontak lain. Guest SHALL diarahkan ke halaman login dengan pengembalian ke halaman detail semula dan SHALL NOT menerima URL `wa.me`. Sistem SHALL hanya mengisi draf pesan tanpa mengirimkannya, sehingga pesan dikirim dan dapat diubah oleh Customer sebelum dikirim.

#### Scenario: Customer menghubungi pemilik

- **WHEN** Customer yang sudah login memilih tombol Hubungi Pemilik pada halaman detail
- **THEN** `wa.me` terbuka dengan draf berisi nama lengkap Customer, nama kost, nama tipe kamar, harga sewa per bulan, dan URL halaman detail tipe kamar

#### Scenario: Guest menghubungi pemilik

- **WHEN** Guest memilih tombol Hubungi Pemilik
- **THEN** halaman login terbuka dengan redirect kembali ke halaman detail semula setelah login berhasil, dan `wa.me` tidak terbuka

#### Scenario: Nomor WhatsApp tidak tersedia

- **WHEN** kost tidak memiliki nomor WhatsApp pemilik
- **THEN** halaman menampilkan keterangan bahwa nomor belum tersedia tanpa tombol tautan

#### Scenario: Tidak ada pilihan Ajukan Sewa

- **WHEN** halaman detail ditampilkan untuk tipe kamar aktif dengan kamar tersedia
- **THEN** hanya tombol Hubungi Pemilik yang tampil dan tidak ada pilihan Ajukan Sewa

#### Scenario: Pesan tidak terkirim otomatis

- **WHEN** draf WhatsApp terbuka
- **THEN** pesan belum terkirim dan Customer dapat mengubahnya sebelum mengirim
