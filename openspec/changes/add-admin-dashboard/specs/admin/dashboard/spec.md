# Spec Delta

## Purpose

Menyediakan dashboard Admin yang memantau antrean verifikasi kost dan penanganan aduan dalam bentuk angka ringkas dan chart yang dapat ditelusuri, sesuai `FR-DSH-02` yang diperluas.

## ADDED Requirements

### Requirement: Dashboard Admin hanya dapat dibuka Admin aktif

Halaman `/admin/dashboard` SHALL hanya dapat dibuka akun berperan Admin yang aktif dan terverifikasi. Akun peran lain SHALL ditolak dengan status 403, dan seluruh angka SHALL mencakup data seluruh pengguna, bukan milik satu akun.

#### Scenario: Admin membuka dashboard

- **WHEN** akun Admin aktif dan terverifikasi membuka `/admin/dashboard`
- **THEN** dashboard Admin ditampilkan

#### Scenario: Peran lain ditolak

- **WHEN** akun Customer atau Pemilik Kost membuka `/admin/dashboard`
- **THEN** permintaan dijawab dengan status 403

### Requirement: Dashboard menampilkan kost menunggu verifikasi dan aduan baru

Dashboard SHALL menampilkan jumlah kost berstatus `menunggu_verifikasi` dan jumlah aduan berstatus `baru` dari seluruh pengguna. Kedua angka SHALL dihitung dari data terbaru saat halaman dimuat.

#### Scenario: Angka mengikuti data terbaru

- **WHEN** Admin menyetujui satu kost lalu membuka ulang dashboard
- **THEN** jumlah kost menunggu verifikasi berkurang satu

#### Scenario: Belum ada data

- **WHEN** belum ada kost menunggu verifikasi dan belum ada aduan baru
- **THEN** kedua angka menampilkan nol, bukan nilai kosong

### Requirement: Dashboard menampilkan jumlah kost per status verifikasi

Dashboard SHALL menampilkan jumlah kost seluruh pengguna untuk setiap status `menunggu_verifikasi`, `disetujui`, `ditolak`, `ditangguhkan`, dan `nonaktif`. Kost terhapus lunak SHALL tidak dihitung, dan status tanpa kost SHALL tetap tampil dengan angka nol.

#### Scenario: Hitungan mengikuti status masing-masing kost

- **WHEN** terdapat tiga kost `menunggu_verifikasi` dan dua kost `disetujui`
- **THEN** chart menampilkan angka tiga dan dua, serta nol untuk tiga status lainnya

#### Scenario: Kost terhapus tidak dihitung

- **WHEN** sebuah kost berstatus `disetujui` dihapus lunak
- **THEN** kost itu tidak lagi menambah hitungan `disetujui`

### Requirement: Dashboard menampilkan jumlah aduan per status dan kategori

Dashboard SHALL menampilkan jumlah aduan untuk setiap status `baru`, `diproses`, dan `selesai`, serta jumlah aduan untuk setiap kategori `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, dan `lainnya`. Status atau kategori tanpa aduan SHALL tetap tampil dengan angka nol.

#### Scenario: Hitungan aduan per status

- **WHEN** terdapat empat aduan `baru`, satu aduan `diproses`, dan tidak ada aduan `selesai`
- **THEN** chart status menampilkan empat, satu, dan nol

#### Scenario: Hitungan aduan per kategori

- **WHEN** terdapat dua aduan `laporan_kost` dan satu aduan `kendala_sistem`
- **THEN** chart kategori menampilkan dua, satu, nol, dan nol

### Requirement: Data dashboard Admin disajikan sebagai chart interaktif yang aksesibel

Ketiga kelompok data SHALL disajikan sebagai chart yang dapat dioperasikan dengan papan ketik. Setiap segmen atau batang SHALL menampilkan label dan angka melalui tooltip saat ditunjuk atau difokuskan, dan setiap chart SHALL memiliki nama aksesibel serta ringkasan teks untuk pembaca layar.

#### Scenario: Tooltip tampil saat segmen ditunjuk

- **WHEN** pengguna menunjuk atau memfokuskan satu segmen chart
- **THEN** tooltip menampilkan nama kategori dan angka segmen tersebut

#### Scenario: Chart dioperasikan dengan papan ketik

- **WHEN** pengguna menekan tombol Tab menuju chart lalu memakai tombol panah
- **THEN** fokus berpindah antar segmen dan tooltip mengikuti segmen yang difokuskan

### Requirement: Chart kost menautkan ke daftar verifikasi tersaring

Memilih batang status pada chart kost SHALL membuka `/admin/kosts` dengan saringan status tersebut. Tautan SHALL hanya dibuat untuk halaman yang sudah ada, dan chart aduan SHALL NOT memiliki tautan selama halaman penanganan aduan belum dibangun.

#### Scenario: Batang status membuka daftar tersaring

- **WHEN** Admin memilih batang status `menunggu_verifikasi`
- **THEN** daftar verifikasi kost terbuka dan hanya memuat kost berstatus `menunggu_verifikasi`

#### Scenario: Chart aduan tanpa tautan mati

- **WHEN** Admin memilih batang pada chart aduan
- **THEN** tidak terjadi navigasi ke halaman yang belum ada

### Requirement: Dashboard Admin menampilkan keadaan kosong yang jelas

Bila belum ada data pada satu kelompok, chart kelompok itu SHALL menampilkan pesan kosong atau lima status bernilai nol sebagaimana berlaku, tanpa memuat halaman galat.

#### Scenario: Belum ada aduan sama sekali

- **WHEN** tabel aduan masih kosong
- **THEN** chart aduan menampilkan pesan bahwa belum ada aduan, bukan halaman galat

### Requirement: Angka dashboard Admin dihitung saat halaman dimuat

Seluruh angka dashboard SHALL dihitung dari data terbaru pada saat halaman dimuat, tanpa memakai nilai tersimpan yang dapat usang.

#### Scenario: Perubahan data langsung tercermin

- **WHEN** Admin mengubah status sebuah aduan lalu membuka ulang dashboard
- **THEN** chart status aduan menampilkan nilai terbaru
