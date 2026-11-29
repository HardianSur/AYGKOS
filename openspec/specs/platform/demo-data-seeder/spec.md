# demo-data-seeder Specification

## Purpose

Menyediakan data demo bervolume besar yang dapat diandalkan untuk pengembangan dan pengujian: seeder yang hanya dipanggil eksplisit, idempoten, mengisi volume yang dijanjikan, dan menempatkan setiap kost pada lokasi nyata sehingga pencarian radius, filter status, dan tata letak daftar penuh dapat dinilai tanpa menunggu data asli.

## Requirements

### Requirement: Seeder demo dipanggil eksplisit dan idempoten

Sistem SHALL menyediakan satu seeder data demo yang hanya berjalan ketika dipanggil dengan nama kelasnya, dan SHALL NOT menjalankannya sebagai bagian dari `migrate:fresh --seed`, `composer setup`, atau pengujian otomatis. Seeder SHALL menghapus lebih dulu baris demo dari pemanggilan sebelumnya sebelum mengisi ulang, SHALL NOT mengubah atau menghapus data non-demo, dan SHALL menghasilkan jumlah baris yang sama pada setiap pemanggilan.

#### Scenario: Pemasangan baru tidak menjalankan seeder demo

- **WHEN** `php artisan migrate:fresh --seed` dijalankan
- **THEN** seeder demo tidak berjalan dan basis data hanya berisi data master serta akun demo bawaan

#### Scenario: Pemanggilan eksplisit mengisi data demo

- **WHEN** `php artisan db:seed --class=DemoDataSeeder` dijalankan pada basis data yang sudah dimigrasi
- **THEN** basis data berisi data demo lengkap sesuai jumlah yang dijanjikan

#### Scenario: Pemanggilan berulang tidak menggandakan baris

- **WHEN** seeder demo dijalankan dua kali berturut-turut
- **THEN** jumlah pengguna, kost, tipe kamar, foto, dan dokumen demo tetap sama seperti setelah pemanggilan pertama

#### Scenario: Data non-demo tidak tersentuh

- **WHEN** seeder demo dijalankan pada basis data yang sudah berisi kost milik pengguna non-demo
- **THEN** kost tersebut beserta foto dan dokumennya tetap utuh

### Requirement: Volume dan kelengkapan data demo

Seeder demo SHALL mengisi 500 akun Pemilik Kost, 700 kost, dan 1500 tipe kamar. Setiap akun Pemilik Kost demo SHALL berperan `pemilik_kost`, aktif, dan sudah terverifikasi identitasnya sehingga boleh mengelola kost. Setiap kost demo SHALL memiliki satu foto bangunan utama, dokumen izin `nib` dan `surat_pernyataan`, sekurang-kurangnya satu fasilitas, dan sekurang-kurangnya satu peraturan. Setiap tipe kamar demo SHALL memiliki satu foto utama dan harga serta jumlah kamar yang memenuhi batas kolom.

#### Scenario: Jumlah baris sesuai janji

- **WHEN** seeder demo selesai dijalankan
- **THEN** terdapat 500 pengguna berperan `pemilik_kost`, 700 baris kost, dan 1500 baris tipe kamar

#### Scenario: Pemilik Kost demo boleh mengelola kost

- **WHEN** seorang Pemilik Kost demo membuka daftar kost miliknya
- **THEN** akses diberikan dan kost miliknya tampil

#### Scenario: Setiap kost punya foto dan dokumen wajib

- **WHEN** sebuah kost demo diperiksa
- **THEN** kost tersebut memiliki tepat satu foto bangunan utama, satu dokumen bertipe `nib`, dan satu dokumen bertipe `surat_pernyataan`

#### Scenario: Tipe kamar memenuhi batas nilai

- **WHEN** sebuah tipe kamar demo diperiksa
- **THEN** harganya lebih besar dari nol dan jumlah kamar tersedia tidak melebihi jumlah kamar total

### Requirement: Distribusi status mencakup seluruh filter publik

Sebagian kost demo SHALL berstatus `disetujui`, dan sisanya SHALL tersebar pada status `menunggu_verifikasi`, `nonaktif`, `ditolak`, `ditangguhkan`, dan terhapus lunak. Sebagian kecil Pemilik Kost demo SHALL dinonaktifkan meskipun kostnya berstatus `disetujui`, dan sebagian tipe kamar demo SHALL berstatus `nonaktif`. Kost berstatus `ditolak` dan `ditangguhkan` SHALL menyimpan alasan penolakan atau penangguhan.

#### Scenario: Daftar publik hanya memuat yang boleh tampil

- **WHEN** daftar kost publik dibuka setelah seeder demo dijalankan
- **THEN** hanya kost berstatus `disetujui` milik Pemilik Kost aktif yang tampil

#### Scenario: Kost terhapus lunak tidak tampil

- **WHEN** daftar kost publik dibuka
- **THEN** kost demo yang terhapus lunak tidak termasuk di dalamnya

#### Scenario: Antrean verifikasi Admin terisi

- **WHEN** Admin membuka antrean verifikasi kost
- **THEN** terdapat kost demo berstatus `menunggu_verifikasi` yang dapat diperiksa

#### Scenario: Tipe kamar nonaktif tidak dihitung

- **WHEN** halaman detail kost menampilkan kisaran harga dan jumlah kamar tersedia
- **THEN** tipe kamar demo berstatus `nonaktif` tidak ikut dihitung

### Requirement: Lokasi kost berada pada alamat nyata

Setiap kost demo SHALL memiliki koordinat yang jatuh di kawasan permukiman nyata pada kota yang tercantum di kolom `city`, bukan pada satu titik pusat kota yang diacak. Kota yang dipakai SHALL terbatas pada kota yang ditampilkan halaman landing. Koordinat dan nama jalan pada alamat SHALL saling konsisten.

#### Scenario: Koordinat berada di kota yang dinyatakan

- **WHEN** kost demo berkolom `city` bernilai suatu kota
- **THEN** koordinatnya berada dalam wilayah kota tersebut, bukan di kota lain atau di perairan

#### Scenario: Kota di luar daftar landing tidak dipakai

- **WHEN** daftar kota pada data demo diperiksa
- **THEN** setiap kota termasuk dalam daftar kota yang ditampilkan halaman landing

### Requirement: Klaster khusus di sekitar Satu University

Sebelas kost demo SHALL berada dalam radius satu kilometer dari Satu University di Jalan BKR, Ancol, Regol, Kota Bandung, dengan koordinat yang menempati blok permukiman nyata di kawasan tersebut dan alamat yang menyebut jalan nyata di sekitarnya. Kesebelas kost tersebut SHALL termasuk dalam 700 kost demo, bukan tambahan di luar jumlah itu, dan SHALL berstatus `disetujui` sehingga dapat diuji dengan pencarian radius.

#### Scenario: Sebelas kost ditemukan dalam radius satu kilometer

- **WHEN** pencarian radius dijalankan dengan pusat Satu University dan radius satu kilometer
- **THEN** tepat sebelas kost demo ditemukan

#### Scenario: Klaster tidak menambah total kost

- **WHEN** jumlah kost demo dihitung
- **THEN** totalnya tetap 700 termasuk sebelas kost klaster Satu University

### Requirement: Satu berkas fisik per aset demo

Seeder demo SHALL menyimpan aset biner sumbernya di dalam repositori, SHALL menyalin setiap aset ke penyimpanan hanya bila belum ada, dan SHALL menunjuk seluruh baris foto serta dokumen ke path berkas yang sama. Setiap berkas aset demo SHALL ada tepat satu kali pada penyimpanan. Foto SHALL tersimpan pada penyimpanan publik sebagai WebP, dan dokumen izin SHALL tersimpan pada penyimpanan privat.

#### Scenario: Foto demo menunjuk satu berkas yang dipakai bersama

- **WHEN** seluruh baris foto demo diperiksa
- **THEN** setiap path menunjuk ke salah satu berkas foto demo, dan setiap berkas foto demo ada tepat satu kali pada penyimpanan publik

#### Scenario: Dokumen izin menunjuk satu berkas privat

- **WHEN** seluruh baris dokumen demo diperiksa
- **THEN** setiap path menunjuk ke satu berkas dokumen demo pada penyimpanan privat dan berkas itu ada tepat satu kali

#### Scenario: Seeder dijalankan ulang tidak menggandakan berkas

- **WHEN** seeder demo dijalankan dua kali
- **THEN** jumlah berkas foto dan dokumen demo pada penyimpanan tidak bertambah

#### Scenario: Aset demo tersedia setelah repositori di-clone

- **WHEN** repositori di-clone bersih lalu seeder demo dijalankan
- **THEN** foto dan dokumen demo tetap tersedia tanpa memerlukan folder sumber gambar di luar repositori