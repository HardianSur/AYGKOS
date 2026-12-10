# owner-dashboard Specification

## Purpose

Menyediakan dashboard bagi Pemilik Kost yang menampilkan ringkasan verifikasi kost, ketersediaan kamar, dan keterisian setiap tipe kamar dalam bentuk chart yang dapat ditelusuri.

## Requirements

### Requirement: Akses dashboard Pemilik Kost terbatas pada pemilik aktif dan terverifikasi

Halaman `/owner/dashboard` SHALL hanya dapat dibuka akun berperan Pemilik Kost yang aktif dan identitasnya terverifikasi. Pengunjung tanpa sesi SHALL dialihkan ke halaman masuk, sedangkan peran lain dan akun nonaktif SHALL ditolak dengan status 403 tanpa menampilkan isi dashboard.

#### Scenario: Pemilik Kost terverifikasi membuka dashboard

- **WHEN** akun Pemilik Kost aktif dan terverifikasi membuka `/owner/dashboard`
- **THEN** halaman dashboard Pemilik Kost ditampilkan

#### Scenario: Peran lain ditolak

- **WHEN** akun Customer atau Admin membuka `/owner/dashboard`
- **THEN** permintaan dijawab dengan status 403

#### Scenario: Pemilik Kost nonaktif ditolak

- **WHEN** akun Pemilik Kost yang sudah dinonaktifkan membuka `/owner/dashboard`
- **THEN** permintaan dijawab dengan status 403

### Requirement: Dashboard menampilkan jumlah kost per status verifikasi

Dashboard SHALL menampilkan jumlah kost milik pengguna yang sedang masuk untuk setiap status `menunggu_verifikasi`, `disetujui`, `ditolak`, `ditangguhkan`, dan `nonaktif`. Kost yang dihapus lunak SHALL tidak dihitung, dan status tanpa kost SHALL tetap tampil dengan angka nol.

#### Scenario: Hitungan mengikuti status masing-masing kost

- **WHEN** Pemilik Kost memiliki dua kost `disetujui` dan satu kost `ditolak`
- **THEN** dashboard menampilkan angka dua untuk `disetujui`, satu untuk `ditolak`, dan nol untuk tiga status lainnya

#### Scenario: Kost pemilik lain dan kost terhapus tidak dihitung

- **WHEN** Pemilik Kost memiliki satu kost aktif dan terdapat kost milik pemilik lain serta kost terhapus lunak
- **THEN** hanya kost miliknya yang belum terhapus yang masuk hitungan

#### Scenario: Belum memiliki kost

- **WHEN** Pemilik Kost belum pernah mengajukan kost
- **THEN** kelima status tampil dengan angka nol

### Requirement: Angka kamar hanya menghitung kost disetujui dan tipe kamar aktif

Jumlah kamar tersedia dan kamar terisi SHALL hanya dihitung dari kost berstatus `disetujui` milik pengguna dan tipe kamar berstatus `aktif` yang belum dihapus lunak. Kamar tersedia SHALL berupa jumlah `available_rooms`, dan kamar terisi SHALL berupa jumlah `total_rooms - available_rooms`.

#### Scenario: Kost belum disetujui tidak dihitung

- **WHEN** Pemilik Kost memiliki kost `menunggu_verifikasi` dengan tipe kamar aktif berisi lima kamar tersedia
- **THEN** lima kamar itu tidak menambah angka kamar tersedia

#### Scenario: Tipe kamar nonaktif tidak dihitung

- **WHEN** kost `disetujui` memiliki satu tipe kamar aktif dan satu tipe kamar nonaktif
- **THEN** hanya kamar dari tipe kamar aktif yang masuk hitungan

#### Scenario: Kamar terisi dihitung dari selisih

- **WHEN** kost `disetujui` memiliki tipe kamar aktif dengan total sepuluh kamar dan tujuh kamar tersedia
- **THEN** dashboard menampilkan tujuh kamar tersedia dan tiga kamar terisi

### Requirement: Keterisian disajikan per tipe kamar

Setiap tipe kamar yang masuk hitungan SHALL disajikan sebagai satu baris berisi nama kost, nama tipe kamar, total kamar, kamar tersedia, kamar terisi, dan persentase keterisian. Persentase SHALL dihitung dari kamar terisi dibagi total kamar, dibulatkan ke bilangan bulat terdekat, dan baris SHALL diurutkan berdasarkan nama kost lalu nama tipe kamar.

#### Scenario: Persentase keterisian dihitung

- **WHEN** sebuah tipe kamar memiliki sepuluh kamar dan tiga di antaranya terisi
- **THEN** baris tipe kamar itu menampilkan persentase tiga puluh persen

#### Scenario: Hanya tipe kamar dalam hitungan yang tampil

- **WHEN** pemilik memiliki tipe kamar pada kost yang belum disetujui
- **THEN** tipe kamar tersebut tidak muncul pada daftar keterisian

### Requirement: Data dashboard disajikan sebagai chart interaktif yang aksesibel

Ketiga kelompok data SHALL disajikan sebagai chart yang dapat dioperasikan dengan papan ketik. Setiap segmen atau batang SHALL menampilkan label dan angka melalui tooltip saat ditunjuk atau difokuskan, dan setiap chart SHALL memiliki nama aksesibel serta ringkasan teks untuk pembaca layar.

#### Scenario: Tooltip tampil saat segmen ditunjuk

- **WHEN** pengguna menunjuk atau memfokuskan satu segmen chart
- **THEN** tooltip menampilkan nama kategori dan angka segmen tersebut

#### Scenario: Chart dioperasikan dengan papan ketik

- **WHEN** pengguna menekan tombol Tab menuju chart lalu memakai tombol panah
- **THEN** fokus berpindah antar segmen dan tooltip mengikuti segmen yang difokuskan

### Requirement: Chart menautkan ke daftar kost dan tipe kamar

Memilih batang status pada chart kost SHALL membuka daftar kost milik pengguna yang tersaring pada status tersebut. Memilih batang tipe kamar SHALL membuka halaman tipe kamar pada kost yang bersangkutan.

#### Scenario: Batang status membuka daftar tersaring

- **WHEN** pengguna memilih batang status `ditolak`
- **THEN** daftar kost terbuka dan hanya memuat kost berstatus `ditolak` milik pengguna tersebut

#### Scenario: Batang tipe kamar membuka halaman tipe kamar

- **WHEN** pengguna memilih batang sebuah tipe kamar
- **THEN** halaman tipe kamar pada kost pemilik tipe kamar itu ditampilkan

### Requirement: Chart keterisian disertai tabel data

Chart keterisian per tipe kamar SHALL disertai tabel dengan kolom nama kost, tipe kamar, total kamar, kamar tersedia, kamar terisi, dan persentase. Tabel SHALL memuat data yang sama dengan chart dan tetap dapat dibaca tanpa chart.

#### Scenario: Tabel memuat baris yang sama dengan chart

- **WHEN** dashboard menampilkan tiga tipe kamar pada chart keterisian
- **THEN** tabel keterisian memuat tiga baris dengan angka yang sama

### Requirement: Dashboard menampilkan keadaan kosong yang jelas

Bila Pemilik Kost belum memiliki kost, dashboard SHALL menampilkan kelima status dengan angka nol beserta tautan untuk mengajukan kost. Bila tidak ada kost `disetujui` dengan tipe kamar `aktif`, chart dan tabel kamar SHALL menampilkan pesan kosong, bukan angka nol yang menyesatkan.

#### Scenario: Belum ada kost sama sekali

- **WHEN** Pemilik Kost belum memiliki kost
- **THEN** dashboard menampilkan angka nol untuk kelima status dan tautan mengajukan kost

#### Scenario: Kost ada tetapi belum disetujui

- **WHEN** Pemilik Kost hanya memiliki kost berstatus `menunggu_verifikasi` atau `ditolak`
- **THEN** chart dan tabel kamar menampilkan pesan bahwa belum ada kost disetujui, bukan angka nol

### Requirement: Angka dashboard dihitung saat halaman dimuat

Seluruh angka dashboard SHALL dihitung dari data terbaru pada saat halaman dimuat, tanpa memakai nilai tersimpan yang dapat usang.

#### Scenario: Perubahan data langsung tercermin

- **WHEN** Pemilik Kost mengubah jumlah kamar tersedia pada sebuah tipe kamar lalu membuka ulang dashboard
- **THEN** angka kamar tersedia menampilkan nilai terbaru
