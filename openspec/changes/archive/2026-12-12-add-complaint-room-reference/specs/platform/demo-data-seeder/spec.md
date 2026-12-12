# Spec Delta

## ADDED Requirements

### Requirement: Seeder demo menyebar tanggal pembuatan ke tiga bulan

Seeder demo SHALL menetapkan `created_at` setiap kost dan tipe kamar ke salah satu dari tiga bulan berurutan yang berakhir pada bulan berjalan (bulan berjalan dan dua bulan sebelumnya), dengan setiap bulan terisi. Tipe kamar SHALL memakai `created_at` kost pemiliknya, dan `reviewed_at` kost SHALL jatuh setelah `created_at`-nya.

#### Scenario: Tiga bulan terisi

- **WHEN** seeder demo selesai dijalankan
- **THEN** kost demo tersebar pada tiga bulan berurutan dan setiap bulan memiliki sekurang-kurangnya satu kost

#### Scenario: Tipe kamar mengikuti tanggal kost

- **WHEN** sebuah tipe kamar demo diperiksa
- **THEN** `created_at`-nya sama dengan `created_at` kost pemiliknya

#### Scenario: Tanggal tinjauan setelah pengajuan

- **WHEN** sebuah kost demo berstatus `disetujui`, `ditolak`, atau `ditangguhkan` diperiksa
- **THEN** `reviewed_at`-nya tidak lebih awal dari `created_at`-nya

### Requirement: Seeder demo membuat aduan bervariasi

Seeder demo SHALL membuat baris `complaints` demo milik akun Customer dan Pemilik Kost demo, mencakup seluruh kategori dan seluruh status, sebagian merujuk kost dan tipe kamar demo, dengan `created_at` tersebar pada tiga bulan yang sama. Aduan demo SHALL bertanda demo sehingga pemanggilan ulang menghapusnya lebih dulu dan jumlahnya stabil.

#### Scenario: Aduan mencakup seluruh kategori dan status

- **WHEN** seeder demo selesai dijalankan
- **THEN** terdapat aduan demo untuk setiap kategori dan setiap status

#### Scenario: Aduan ber-room merujuk tipe kamar milik kostnya

- **WHEN** sebuah aduan demo yang merujuk tipe kamar diperiksa
- **THEN** `kost_id` dan `room_type_id`-nya sama-sama terisi dan tipe kamar itu milik kost tersebut

#### Scenario: Tanggal aduan tersebar tiga bulan

- **WHEN** seeder demo selesai dijalankan
- **THEN** aduan demo tersebar pada tiga bulan berurutan dan tidak mendahului `created_at` kost yang dirujuknya

#### Scenario: Pemanggilan berulang tidak menggandakan aduan

- **WHEN** seeder demo dijalankan dua kali berturut-turut
- **THEN** jumlah aduan demo tetap sama seperti setelah pemanggilan pertama

#### Scenario: Aduan non-demo tidak tersentuh

- **WHEN** seeder demo dijalankan pada basis data yang berisi aduan milik pengguna non-demo
- **THEN** aduan tersebut tetap utuh