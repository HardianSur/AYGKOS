# Spec Delta

## ADDED Requirements

### Requirement: Halaman detail menampilkan satu tipe kamar

Halaman `GET /kosts/{kost}/tipe/{roomType}` SHALL menampilkan nama kost, nama tipe kamar, harga per bulan, jumlah kamar tersedia, spesifikasi kamar, fasilitas kamar, aturan khusus, dan catatan Pemilik. Harga SHALL ditampilkan sebagai harga per bulan tanpa pilihan periode pembayaran.

#### Scenario: Tipe kamar tampil lengkap

- **WHEN** pengguna membuka detail tipe kamar aktif yang memiliki spesifikasi, fasilitas, aturan khusus, dan catatan
- **THEN** halaman menampilkan seluruh data tersebut beserta harga per bulan dan jumlah kamar tersedia

#### Scenario: Tipe kamar tanpa aturan khusus

- **WHEN** tipe kamar aktif tidak memiliki aturan khusus atau catatan
- **THEN** bagian tersebut tidak dirender dan bagian lain tetap tampil

#### Scenario: Tipe kamar penuh tetap dapat dibuka

- **WHEN** tipe kamar aktif memiliki `available_rooms` nol
- **THEN** halaman tetap tampil dengan keterangan kamar penuh

### Requirement: Halaman detail menyertakan konteks kost

Halaman detail tipe kamar SHALL menampilkan deskripsi kost, fasilitas umum, aturan kost, peta lokasi kost, dan nama Pemilik Kost. Fasilitas umum dan aturan kost SHALL ditampilkan satu kali per halaman, bukan diulang pada setiap bagian.

#### Scenario: Konteks kost tampil

- **WHEN** pengguna membuka detail tipe kamar pada kost yang memiliki fasilitas umum, aturan kost, dan deskripsi
- **THEN** halaman menampilkan fasilitas umum, aturan kost, deskripsi, peta lokasi, dan nama Pemilik Kost

#### Scenario: Kost tanpa fasilitas umum

- **WHEN** kost tidak memiliki fasilitas umum atau aturan kost
- **THEN** bagian kosong disembunyikan tanpa menyisakan judul tanpa isi

### Requirement: Detail tipe kamar hanya untuk tipe dan kost publik

Halaman detail SHALL hanya tersedia ketika tipe kamar berstatus `aktif`, kost berstatus `disetujui`, pemilik aktif, dan tipe kamar menunjuk kost pada URL. Permintaan lain SHALL dijawab sebagai tidak ditemukan.

#### Scenario: Tipe kamar nonaktif tidak dapat dibuka

- **WHEN** pengguna membuka detail tipe kamar berstatus `nonaktif`
- **THEN** halaman menjawab tidak ditemukan

#### Scenario: Tipe kamar milik kost lain ditolak

- **WHEN** URL memuat kost A dan tipe kamar milik kost B
- **THEN** halaman menjawab tidak ditemukan

#### Scenario: Kost nonpublik tidak dapat dibuka

- **WHEN** pengguna membuka detail tipe kamar pada kost yang belum disetujui, ditangguhkan, terhapus lunak, atau pemiliknya nonaktif
- **THEN** halaman menjawab tidak ditemukan

### Requirement: Galeri menampilkan lima foto dengan aksi lihat semua

Galeri SHALL menampilkan paling banyak lima foto halaman: satu foto besar dan empat thumbnail. Foto kelima SHALL memiliki overlay `Lihat Semua Foto`; bila foto kurang dari lima, overlay SHALL menempel pada foto terakhir. Aksi tersebut SHALL membuka dialog tanpa berpindah halaman dan tanpa mengubah URL.

#### Scenario: Lima foto tersedia

- **WHEN** halaman memiliki lima foto atau lebih
- **THEN** galeri menampilkan lima foto dan overlay `Lihat Semua Foto` berada pada foto kelima

#### Scenario: Foto kurang dari lima

- **WHEN** halaman hanya memiliki tiga foto
- **THEN** galeri menampilkan tiga foto dan overlay `Lihat Semua Foto` berada pada foto ketiga

#### Scenario: Dialog dibuka

- **WHEN** pengguna memilih overlay `Lihat Semua Foto`
- **THEN** dialog berisi seluruh foto halaman tampil tanpa memuat ulang halaman dan alamat halaman tidak berubah

### Requirement: Galeri penuh dikelompokkan per kategori

Dialog galeri penuh SHALL menampilkan foto terkelompok sebagai `bangunan`, `kamar`, `kamar_mandi`, dan `fasilitas_umum`, dengan label berbahasa Indonesia. Kelompok tanpa foto SHALL NOT ditampilkan. Foto `kamar` dan `kamar_mandi` SHALL hanya berasal dari tipe kamar yang sedang dibuka, sedangkan foto `bangunan` dan `fasilitas_umum` SHALL berasal dari level kost.

#### Scenario: Kelompok kosong disembunyikan

- **WHEN** halaman memiliki foto `kamar` dan `bangunan` tetapi tidak memiliki foto `kamar_mandi` maupun `fasilitas_umum`
- **THEN** dialog hanya menampilkan kelompok Kamar dan Bangunan

#### Scenario: Foto tipe kamar lain tidak ikut tampil

- **WHEN** kost yang sama memiliki foto kamar pada tipe kamar lain
- **THEN** foto tipe kamar lain tersebut tidak muncul pada dialog galeri tipe kamar ini

### Requirement: Tipe kamar lain ditampilkan pada halaman yang sama

Halaman detail SHALL menampilkan section `Tipe kamar lain di {nama kost}` berisi seluruh tipe kamar aktif lain pada kost yang sama. Setiap kartu SHALL memuat foto utama, nama tipe kamar, harga per bulan, jumlah kamar tersedia, dan tautan ke detail tipe kamar tersebut. Section SHALL disembunyikan bila tidak ada tipe kamar aktif lain.

#### Scenario: Tipe kamar lain tersedia

- **WHEN** kost memiliki tiga tipe kamar aktif dan satu tipe kamar nonaktif
- **THEN** halaman menampilkan dua tipe kamar aktif lain tanpa tipe kamar yang sedang dibuka dan tanpa tipe kamar nonaktif

#### Scenario: Tidak ada tipe kamar lain

- **WHEN** kost hanya memiliki satu tipe kamar aktif
- **THEN** section tipe kamar lain tidak dirender

#### Scenario: Tautan berpindah tipe kamar

- **WHEN** pengguna memilih kartu tipe kamar lain
- **THEN** halaman membuka detail tipe kamar yang dipilih pada kost yang sama

### Requirement: Tombol Hubungi Pemilik membuka draf WhatsApp

Halaman detail SHALL menampilkan tombol `Hubungi Pemilik` yang membuka `wa.me` dengan draf pesan berisi nama kost dan nama tipe kamar. Tombol SHALL dapat dipakai Guest maupun Customer tanpa login. Halaman SHALL NOT menawarkan pilihan Ajukan Sewa atau mengirim pesan secara otomatis.

#### Scenario: Guest menghubungi pemilik

- **WHEN** Guest memilih tombol Hubungi Pemilik
- **THEN** WhatsApp terbuka dengan draf pesan berisi nama kost dan nama tipe kamar, tanpa pengalihan ke login

#### Scenario: Nomor WhatsApp tidak tersedia

- **WHEN** kost tidak memiliki nomor WhatsApp pemilik
- **THEN** halaman menampilkan keterangan bahwa nomor belum tersedia tanpa tombol tautan

#### Scenario: Tidak ada pilihan Ajukan Sewa

- **WHEN** halaman detail ditampilkan untuk tipe kamar aktif dengan kamar tersedia
- **THEN** halaman hanya menampilkan aksi Tanya Kost melalui tombol Hubungi Pemilik

## REMOVED Requirements

### Requirement: Halaman detail kost menampilkan tipe kamar berurutan

**Reason**: Detail berpindah dari satu halaman per kost yang memuat seluruh tipe kamar menjadi satu halaman per tipe kamar.

**Migration**: Gunakan `GET /kosts/{kost}/tipe/{roomType}`. Setiap halaman menampilkan satu tipe kamar dan menautkan tipe kamar aktif lain pada section `Tipe kamar lain di {nama kost}`.

### Requirement: Ajukan Sewa merujuk tipe kamar yang tersedia

**Reason**: Halaman detail mengikuti template dengan satu tombol `Hubungi Pemilik` berupa tautan WhatsApp langsung. FR-KTK-02, FR-KTK-03, FR-KTK-04, dan FR-KTK-06 ditunda ke revisi terpisah.

**Migration**: Gunakan tombol `Hubungi Pemilik` dengan draf pesan berisi nama kost dan nama tipe kamar. Pilihan Ajukan Sewa beserta validasi kamar tersedia belum disediakan.
