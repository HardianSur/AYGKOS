# owner/room-type-management Specification

## Purpose

Mengatur pengelolaan tipe kamar oleh Pemilik Kost pada kost miliknya: menambah, mengubah, mengaktifkan, menonaktifkan, dan menghapus tipe kamar beserta fasilitas, peraturan khusus, nilai spesifikasi, dan foto kategorinya.

## Requirements

### Requirement: Halaman pengelolaan tipe kamar hanya terbuka bagi pemilik kost

Halaman daftar dan formulir tipe kamar SHALL hanya dapat dibuka oleh Pemilik Kost aktif dan terverifikasi yang memiliki kost tersebut. Peran lain, akun nonaktif, dan pemilik kost lain SHALL ditolak dengan status 403 tanpa menampilkan isi halaman.

#### Scenario: Pemilik membuka tipe kamar kostnya

- **WHEN** Pemilik Kost terverifikasi membuka halaman tipe kamar pada kost miliknya
- **THEN** daftar tipe kamar kost tersebut tampil beserta data master fasilitas, peraturan, dan spesifikasi berlingkup kamar

#### Scenario: Pemilik lain ditolak

- **WHEN** Pemilik Kost membuka tipe kamar pada kost yang dimiliki akun lain
- **THEN** permintaan dijawab dengan status 403

#### Scenario: Customer ditolak

- **WHEN** akun Customer membuka halaman tipe kamar sebuah kost
- **THEN** permintaan dijawab dengan status 403

#### Scenario: Akun nonaktif ditolak

- **WHEN** Pemilik Kost yang sudah dinonaktifkan membuka halaman tipe kamar kostnya
- **THEN** permintaan dijawab dengan status 403

### Requirement: Tipe kamar baru selalu berstatus nonaktif

Pembuatan tipe kamar SHALL mengabaikan kolom status pada masukan dan menyimpan tipe kamar baru berstatus `nonaktif`. Nilai status SHALL hanya berubah melalui aksi pengaktifan dan penonaktifan.

#### Scenario: Status kiriman diabaikan

- **WHEN** formulir pembuatan dikirim dengan kolom status bernilai `aktif`
- **THEN** tipe kamar tersimpan berstatus `nonaktif` dan tidak tampil kepada publik

#### Scenario: Tipe kamar baru tampil di daftar pemilik

- **WHEN** Pemilik Kost menyimpan tipe kamar baru
- **THEN** tipe kamar tersebut tampil pada halaman tipe kamar kostnya

### Requirement: Data pokok tipe kamar divalidasi sebelum disimpan

Nama SHALL wajib diisi dan unik di antara tipe kamar yang belum dihapus pada kost yang sama. Harga sewa per bulan, jumlah kamar, dan kamar tersedia SHALL berupa bilangan bulat dengan harga dan jumlah kamar lebih besar dari nol serta kamar tersedia antara nol dan jumlah kamar. Catatan bersifat opsional.

#### Scenario: Kamar tersedia melebihi jumlah kamar ditolak

- **WHEN** formulir dikirim dengan kamar tersedia 5 dan jumlah kamar 3
- **THEN** permintaan ditolak dengan pesan galat pada kolom kamar tersedia dan tidak ada baris tersimpan

#### Scenario: Nama ganda pada kost yang sama ditolak

- **WHEN** Pemilik Kost menyimpan tipe kamar bernama "AC" padahal kost tersebut sudah memiliki tipe kamar bernama "AC"
- **THEN** permintaan ditolak dengan pesan galat pada kolom nama

#### Scenario: Harga nol ditolak

- **WHEN** formulir dikirim dengan harga sewa per bulan 0
- **THEN** permintaan ditolak dengan pesan galat pada kolom harga

#### Scenario: Catatan boleh kosong

- **WHEN** formulir dikirim tanpa mengisi catatan
- **THEN** tipe kamar tersimpan dan kolom catatan bernilai kosong

### Requirement: Fasilitas, peraturan, dan spesifikasi tipe kamar dipilih dari master

Fasilitas SHALL dipilih dari master ber-`scope` `kamar` dan peraturan khusus dari master ber-`scope` `kamar`; nilai di luar master yang ada SHALL ditolak. Nilai spesifikasi SHALL mengikuti `input_type` masternya: `number` menerima angka, `boolean` menerima benar atau salah, dan `text` menerima teks paling panjang 100 karakter. Bila master mengisi `options`, nilai SHALL salah satu dari daftar itu, formulir menampilkannya sebagai pilihan, dan pesan galat SHALL memakai nama spesifikasi, bukan ID.

#### Scenario: Fasilitas di luar lingkup kamar ditolak

- **WHEN** formulir dikirim dengan fasilitas ber-`scope` `umum` pada kolom fasilitas kamar
- **THEN** permintaan ditolak dan tidak ada pasangan fasilitas tersimpan

#### Scenario: Nilai spesifikasi tidak sesuai jenis masukan ditolak

- **WHEN** nilai spesifikasi ber-`input_type` `number` diisi teks yang bukan angka
- **THEN** permintaan ditolak dengan pesan galat pada spesifikasi tersebut

#### Scenario: Nilai di luar pilihan baku ditolak

- **WHEN** nilai spesifikasi yang memiliki `options` diisi di luar daftar pilihan
- **THEN** permintaan ditolak dengan pesan galat yang menyebut nama spesifikasi, bukan ID-nya

#### Scenario: Peraturan khusus boleh kosong

- **WHEN** formulir dikirim tanpa memilih peraturan khusus
- **THEN** tipe kamar tersimpan dan tidak ada pasangan peraturan kamar tersimpan

### Requirement: Foto tipe kamar disimpan berkategori dengan satu foto utama

Formulir tipe kamar SHALL menerima paling banyak sepuluh foto per kategori berformat JPG, PNG, atau WebP berukuran paling besar 3 MB per berkas, dengan kategori `kamar` atau `kamar_mandi`. Foto pertama yang diunggah SHALL ditandai utama, dan Pemilik Kost SHALL dapat memilih foto utama lain di antara foto yang sudah tersimpan. Path berkas SHALL tersimpan pada `photos` dengan `room_type_id` menunjuk tipe kamar tersebut.

#### Scenario: Foto pertama menjadi utama

- **WHEN** Pemilik Kost mengunggah tiga foto pada satu tipe kamar tanpa memilih foto utama
- **THEN** foto pertama tersimpan dengan tanda utama dan dua lainnya tidak

#### Scenario: Foto utama dipindahkan

- **WHEN** Pemilik Kost memilih foto ketiga sebagai foto utama
- **THEN** hanya foto ketiga bertanda utama dan penandaan foto pertama dilepas

#### Scenario: Berkas melebihi batas ditolak

- **WHEN** Pemilik Kost mengunggah foto berukuran 4 MB pada formulir tipe kamar
- **THEN** permintaan ditolak dan tidak ada baris tipe kamar maupun foto tersimpan

#### Scenario: Sepuluh foto tiap kategori diterima

- **WHEN** Pemilik Kost mengunggah sepuluh foto kamar dan sepuluh foto kamar mandi pada satu tipe kamar
- **THEN** kedua puluh foto tersimpan dengan kategori masing-masing

#### Scenario: Melebihi sepuluh foto pada satu kategori ditolak

- **WHEN** Pemilik Kost mengirim sebelas foto berkategori `kamar` sekaligus, termasuk foto yang sudah tersimpan
- **THEN** permintaan ditolak dengan pesan galat pada kolom foto

#### Scenario: Hapus foto menghapus berkasnya

- **WHEN** Pemilik Kost menghapus satu foto tipe kamar
- **THEN** baris foto hilang dan berkas tersebut tidak lagi ada di penyimpanan

### Requirement: Tipe kamar dapat diaktifkan dan dinonaktifkan terpisah dari penyuntingan

Pemilik Kost SHALL dapat mengubah status tipe kamar antara `aktif` dan `nonaktif` tanpa membuka formulir penyuntingan. Aksi ini SHALL hanya mengubah status dan tidak menyentuh data lain pada tipe kamar.

#### Scenario: Tipe kamar diaktifkan

- **WHEN** Pemilik Kost mengaktifkan tipe kamar berstatus `nonaktif` pada kost berstatus `disetujui`
- **THEN** statusnya menjadi `aktif` dan tipe kamar tersebut tampil pada halaman detail publik

#### Scenario: Tipe kamar dinonaktifkan

- **WHEN** Pemilik Kost menonaktifkan tipe kamar berstatus `aktif`
- **THEN** statusnya menjadi `nonaktif` dan tipe kamar tersebut hilang dari halaman detail publik sementara data lainnya tidak berubah

#### Scenario: Status tidak dapat diubah pemilik lain

- **WHEN** Pemilik Kost mengubah status tipe kamar pada kost yang bukan miliknya
- **THEN** permintaan ditolak dengan status 403 dan status tidak berubah

### Requirement: Tipe kamar diubah seluruhnya dalam satu penyimpanan

Penyimpanan perubahan SHALL mengganti data tipe kamar beserta pasangan fasilitas, peraturan khusus, nilai spesifikasi, dan foto yang dikirim, sehingga pasangan yang tidak lagi dipilih hilang. Bila satu langkah gagal, SHALL tidak ada perubahan tersisa dan berkas foto yang sudah tertulis SHALL dihapus.

#### Scenario: Fasilitas yang dilepas hilang

- **WHEN** Pemilik Kost menyimpan perubahan dengan melepas fasilitas "AC" dari pilihan
- **THEN** pasangan tipe kamar dan fasilitas "AC" tidak lagi tersimpan

#### Scenario: Perubahan gagal tidak meninggalkan data separuh jadi

- **WHEN** penyimpanan baris basis data gagal setelah berkas foto tertulis
- **THEN** tidak ada perubahan tersimpan dan berkas yang sudah tertulis tidak tertinggal di penyimpanan

### Requirement: Tipe kamar dihapus secara lunak dan namanya bebas dipakai ulang

Penghapusan tipe kamar SHALL mengisi `deleted_at` pada baris tipe kamar, menghapus berkas fotonya dari penyimpanan, dan tidak menghapus baris foto secara fisik. Setelah dihapus, tipe kamar SHALL tidak tampil pada daftar pemilik maupun halaman publik, dan nama yang sama SHALL dapat dipakai kembali pada kost yang sama.

#### Scenario: Tipe kamar terhapus hilang dari daftar

- **WHEN** Pemilik Kost menghapus satu tipe kamar
- **THEN** tipe kamar tersebut tidak tampil pada daftar tipe kamar kostnya dan barisnya tetap tersimpan dengan `deleted_at` terisi

#### Scenario: Nama bekas tipe kamar terhapus dapat dipakai lagi

- **WHEN** Pemilik Kost menghapus tipe kamar bernama "AC" lalu membuat tipe kamar baru bernama "AC" pada kost yang sama
- **THEN** tipe kamar baru tersimpan tanpa melanggar aturan unik

#### Scenario: Pemilik lain tidak dapat menghapus

- **WHEN** Pemilik Kost menghapus tipe kamar pada kost yang bukan miliknya
- **THEN** permintaan ditolak dengan status 403 dan tipe kamar tidak terhapus

### Requirement: Data contoh menyediakan kost terverifikasi beserta tipe kamarnya

Sistem SHALL menyediakan satu seeder yang membuat kost berstatus `disetujui` beserta dua tipe kamar — satu `aktif` dan satu `nonaktif` — lengkap dengan fasilitas kamar, peraturan khusus, dan nilai spesifikasi, sehingga pengelolaan tipe kamar dapat diuji tanpa menunggu fitur verifikasi Admin selesai.

#### Scenario: Seeder menyiapkan kost terverifikasi

- **WHEN** seeder dijalankan pada basis data pengembangan
- **THEN** tersedia kost berstatus `disetujui` dengan `reviewed_at` terisi dan dua tipe kamar berstatus berbeda beserta pivotnya

#### Scenario: Kost hasil seeder tampil kepada publik

- **WHEN** daftar publik dimuat setelah seeder dijalankan
- **THEN** kost tersebut tampil dan hanya tipe kamar berstatus `aktif` yang dihitung

### Requirement: Tipe kamar dibekukan saat permintaan hapus kost menunggu

Saat Pemilik Kost mencatat permintaan hapus, seluruh tipe kamar belum terhapus pada kost tersebut SHALL berubah menjadi `ditangguhkan` dalam transaksi yang sama dengan penulisan `deletion_requested_at`. Status sebelum beku SHALL disimpan per tipe kamar sehingga `aktif` dan `nonaktif` dapat dipulihkan persis. `ditangguhkan` SHALL NOT dapat dipilih Pemilik Kost melalui aksi status.

#### Scenario: Semua tipe kamar menjadi ditangguhkan

- **WHEN** Pemilik Kost mengajukan permintaan hapus pada kost yang memiliki dua tipe kamar `aktif` dan satu tipe kamar `nonaktif`
- **THEN** ketiga tipe kamar berstatus `ditangguhkan` dan status sebelumnya tersimpan pada masing-masing baris

#### Scenario: Pembatalan mengembalikan status persis

- **WHEN** Pemilik Kost membatalkan permintaan hapus yang sempat membekukan tipe kamar `aktif` dan `nonaktif`
- **THEN** tipe kamar yang semula `aktif` kembali `aktif`, yang semula `nonaktif` kembali `nonaktif`, dan status sebelum beku dikosongkan

#### Scenario: Penolakan Admin mengembalikan status persis

- **WHEN** Admin menolak permintaan hapus yang sempat membekukan tipe kamar
- **THEN** setiap tipe kamar kembali ke status sebelum beku dan status sebelum beku dikosongkan

#### Scenario: Persetujuan Admin menghapus tipe kamar

- **WHEN** Admin menyetujui permintaan hapus
- **THEN** kost dan seluruh tipe kamarnya terhapus permanen tanpa proses pengembalian status

#### Scenario: Kegagalan membekukan membatalkan permintaan

- **WHEN** satu langkah pembekuan tipe kamar gagal di tengah transaksi
- **THEN** penanda permintaan hapus dan seluruh perubahan status tipe kamar dibatalkan

### Requirement: Pengelolaan tipe kamar ditolak selama pembekuan

Selama `deletion_requested_at` pada kost terisi, backend SHALL menolak pembuatan, perubahan, penghapusan, dan perubahan status tipe kamar pada kost tersebut. Penolakan SHALL berlaku juga bila permintaan dikirim langsung tanpa melewati antarmuka. Halaman daftar tipe kamar SHALL tetap dapat dibuka untuk dilihat.

#### Scenario: Tambah tipe kamar ditolak

- **WHEN** Pemilik Kost mengirim formulir tipe kamar baru pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan tidak ada tipe kamar tersimpan

#### Scenario: Ubah tipe kamar ditolak

- **WHEN** Pemilik Kost mengirim perubahan tipe kamar pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan data tipe kamar tidak berubah

#### Scenario: Hapus tipe kamar ditolak

- **WHEN** Pemilik Kost meminta menghapus tipe kamar pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan tipe kamar tidak terhapus

#### Scenario: Ubah status tipe kamar ditolak

- **WHEN** Pemilik Kost mengirim status `aktif` atau `nonaktif` untuk tipe kamar pada kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan status tipe kamar tetap `ditangguhkan`

#### Scenario: Daftar tipe kamar tetap dapat dilihat

- **WHEN** Pemilik Kost membuka halaman daftar tipe kamar pada kost yang permintaan hapusnya menunggu
- **THEN** halaman tampil beserta tipe kamar berstatus `ditangguhkan` tanpa kendali tambah, ubah, hapus, atau aktif/nonaktif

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
