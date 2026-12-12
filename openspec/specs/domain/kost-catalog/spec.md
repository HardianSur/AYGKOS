# kost-catalog Specification

## Purpose

Menyimpan data kost yang diiklankan Pemilik Kost beserta foto, fasilitas, dan kamarnya, sehingga pencarian, penyaringan, dan halaman detail kost memiliki sumber data yang lengkap dan konsisten.

## Requirements

### Requirement: Kost menyimpan data lokasi, klasifikasi, dan status verifikasi

Setiap baris `kosts` SHALL menyimpan pemilik, nama, alamat lengkap, kota, koordinat lintang dan bujur, tipe kost, deskripsi, dan status verifikasi dengan nilai awal menunggu verifikasi. Status SHALL berupa salah satu dari `menunggu_verifikasi`, `disetujui`, `ditolak`, `nonaktif`, atau `ditangguhkan`. Tipe SHALL berupa salah satu dari `putra`, `putri`, atau `campur`. Peraturan dan dokumen verifikasi SHALL NOT disimpan sebagai kolom pada `kosts`.

#### Scenario: Kost baru berstatus menunggu verifikasi

- **WHEN** sebuah kost dibuat tanpa menyebut status
- **THEN** `status` bernilai `menunggu_verifikasi`

#### Scenario: Penolakan dan penangguhan menyimpan alasan

- **WHEN** Admin menolak atau menangguhkan sebuah kost dengan alasan
- **THEN** `status_reason` terisi dan `reviewed_by` serta `reviewed_at` mencatat Admin beserta waktunya

#### Scenario: Koordinat wajib terisi

- **WHEN** sebuah kost hendak disimpan tanpa `latitude` atau `longitude`
- **THEN** basis data menolak penyisipan

#### Scenario: Pemilik Kost memiliki lebih dari satu kost

- **WHEN** seorang Pemilik Kost dengan satu kost yang sudah disetujui menambahkan kost kedua
- **THEN** kost kedua tersimpan dengan status `menunggu_verifikasi` dan dokumen izinnya sendiri

### Requirement: Foto kost tersimpan sebagai path dan satu foto ditandai utama

Setiap baris `photos` SHALL menyimpan path berkas, bukan URL, `kost_id`, `room_type_id` yang boleh kosong, `category`, `sort_order`, dan `is_primary`. `category` SHALL berupa salah satu dari `bangunan`, `kamar`, `kamar_mandi`, atau `fasilitas_umum`. Foto SHALL hanya ditandai utama satu kali per kost, dan satu kali per tipe kamar untuk foto bertipe kamar.

#### Scenario: Foto tersimpan sebagai path relatif

- **WHEN** sebuah foto kost disimpan
- **THEN** kolom `photo_path` memuat path atau key objek dan tidak memuat URL lengkap

#### Scenario: Foto utama ditandai

- **WHEN** sebuah foto ditetapkan sebagai foto utama
- **THEN** `is_primary` bernilai benar pada foto tersebut dan tidak ada foto lain bertanda utama pada tingkat yang sama

#### Scenario: Kategori bangunan berada di level kost

- **WHEN** sebuah foto berkategori `bangunan` atau `fasilitas_umum` disimpan
- **THEN** `room_type_id` bernilai kosong

#### Scenario: Kategori kamar wajib milik sebuah tipe kamar

- **WHEN** sebuah foto berkategori `kamar` atau `kamar_mandi` disimpan
- **THEN** `room_type_id` terisi dan menunjuk tipe kamar pada kost yang sama

#### Scenario: Dua foto utama pada satu tipe kamar ditolak

- **WHEN** sebuah foto ditandai utama padahal tipe kamar yang sama sudah memiliki foto utama
- **THEN** basis data menolak penandaan kedua

#### Scenario: Foto utama bangunan tidak membatasi tipe kamar

- **WHEN** kost memiliki foto utama bangunan dan setiap tipe kamarnya memiliki foto utama sendiri
- **THEN** seluruh penandaan tersimpan tanpa melanggar aturan unik

### Requirement: Fasilitas berupa data master dan dihubungkan banyak ke banyak

Setiap fasilitas SHALL berasal dari master `facilities` dengan `name` unik dan `scope` bernilai `umum` atau `kamar`. Hubungan fasilitas umum dengan kost SHALL disimpan pada `kost_facilities`, dan hubungan fasilitas kamar dengan tipe kamar SHALL disimpan pada `room_type_facilities`. Pasangan yang sama SHALL NOT tersimpan dua kali, dan pasangan SHALL NOT melanggar `scope`.

#### Scenario: Fasilitas yang sama tidak tercatat dua kali pada satu kost

- **WHEN** sebuah pasangan kost dan fasilitas disimpan dua kali
- **THEN** basis data menolak pasangan kedua

#### Scenario: Nama fasilitas unik antarkost

- **WHEN** sebuah fasilitas disimpan dengan nama yang sudah ada
- **THEN** basis data menolak penyisipan

#### Scenario: Fasilitas berlingkup kamar tidak dapat dipasang pada kost

- **WHEN** sebuah fasilitas ber-`scope` `kamar` disimpan ke `kost_facilities`
- **THEN** penyimpanan ditolak

#### Scenario: Menghapus kost membersihkan pasangan fasilitasnya

- **WHEN** sebuah kost dihapus secara paksa
- **THEN** baris `kost_facilities`, `room_type_facilities`, dan `photos` miliknya ikut terhapus sementara baris `facilities` tetap ada

### Requirement: Hanya kost disetujui milik akun aktif yang tampil kepada publik

Kost SHALL tampil kepada publik hanya ketika berstatus `disetujui`, belum dihapus secara lunak, dan pemiliknya berstatus aktif. Setiap tipe kamar SHALL tampil hanya ketika berstatus `aktif`; tipe kamar berstatus `nonaktif` atau `ditangguhkan` SHALL NOT tampil pada daftar publik maupun halaman detail. Kost berstatus lain SHALL tetap tersimpan dan tetap dapat dikelola pemiliknya.

#### Scenario: Kost menunggu verifikasi tidak tampil

- **WHEN** kost berstatus `menunggu_verifikasi` dicari melalui daftar publik
- **THEN** kost tersebut tidak muncul pada hasil

#### Scenario: Kost milik akun nonaktif hilang dari daftar publik

- **WHEN** akun pemilik sebuah kost dinonaktifkan Admin
- **THEN** kost miliknya tidak muncul pada daftar publik meskipun statusnya `disetujui`, dan data kost tidak berubah

#### Scenario: Kost disetujui milik akun aktif tampil

- **WHEN** kost berstatus `disetujui` dimiliki akun aktif dan belum dihapus
- **THEN** kost tersebut muncul pada daftar publik

#### Scenario: Tipe kamar nonaktif tidak tampil

- **WHEN** kost berstatus `disetujui` memiliki satu tipe kamar berstatus `nonaktif`
- **THEN** tipe kamar tersebut tidak tampil pada halaman detail maupun dihitung pada jumlah kamar tersedia

#### Scenario: Tipe kamar ditangguhkan tidak tampil

- **WHEN** sebuah kost sedang menunggu keputusan permintaan hapus sehingga tipe kamarnya berstatus `ditangguhkan`
- **THEN** tipe kamar tersebut tidak tampil pada daftar publik maupun halaman detail dan tidak dihitung sebagai kamar tersedia, sehingga kost tanpa tipe kamar aktif tidak muncul pada pencarian

### Requirement: Menghapus kost menghapus kamarnya dan menyembunyikan kost

Penghapusan kost SHALL mengikuti dua jalur: langsung oleh Pemilik Kost untuk status `menunggu_verifikasi`, `ditolak`, dan `nonaktif`; atau setelah disetujui Admin untuk status `disetujui` dan `ditangguhkan`. Penghapusan SHALL menghilangkan baris kost beserta foto, tipe kamar, dokumen, fasilitas, dan peraturannya, bukan sekadar menyembunyikannya.

#### Scenario: Kamar ikut tersembunyi saat kost dihapus

- **WHEN** seorang Pemilik Kost menghapus kost berstatus `ditolak`
- **THEN** kost dan seluruh tipe kamarnya tidak lagi muncul pada daftar mana pun

#### Scenario: Kamar tidak dapat diakses melalui kost yang terhapus

- **WHEN** tipe kamar dari kost yang sudah dihapus diambil melalui relasi baku dari kost
- **THEN** tipe kamar tersebut tidak ikut terambil

#### Scenario: Penghapusan setelah persetujuan Admin

- **WHEN** Admin menyetujui permintaan hapus kost berstatus `disetujui`
- **THEN** baris kost dan seluruh baris turunannya tidak lagi tersimpan

### Requirement: Tipe kamar menyimpan nama, harga, dan ketersediaan

Setiap baris `room_types` SHALL menyimpan `kost_id`, `name` unik per kost di antara baris belum dihapus, `price_per_month`, `total_rooms`, `available_rooms`, `notes` opsional, `status`, dan `status_before_freeze` opsional. `status` SHALL `aktif`, `nonaktif`, atau `ditangguhkan` (awal `nonaktif`); `ditangguhkan` hanya ditulis sistem saat pembekuan. `available_rooms` SHALL NOT melebihi `total_rooms`; `total_rooms` SHALL lebih dari nol. Nama tipe terhapus lunak bebas dipakai lagi.

#### Scenario: Tipe kamar baru berstatus nonaktif

- **WHEN** sebuah tipe kamar dibuat tanpa menyebut status
- **THEN** `status` bernilai `nonaktif`

#### Scenario: Status sebelumnya tersimpan saat beku

- **WHEN** sistem membekukan tipe kamar berstatus `aktif`
- **THEN** `status` menjadi `ditangguhkan` dan `status_before_freeze` berisi `aktif`

#### Scenario: Nama tipe kamar boleh sama pada kost berbeda

- **WHEN** dua kost berbeda masing-masing memiliki tipe kamar bernama "AC"
- **THEN** kedua baris tersimpan tanpa melanggar aturan unik

#### Scenario: Nama tipe kamar terhapus dapat dipakai ulang

- **WHEN** tipe kamar bernama "AC" pada sebuah kost dihapus secara lunak lalu dibuat tipe kamar baru bernama "AC" pada kost yang sama
- **THEN** tipe kamar baru tersimpan tanpa melanggar aturan unik

#### Scenario: Ketersediaan melebihi jumlah kamar ditolak

- **WHEN** sebuah tipe kamar disimpan dengan `available_rooms` lebih besar dari `total_rooms`
- **THEN** basis data menolak penyisipan

#### Scenario: Harga tidak valid ditolak

- **WHEN** sebuah tipe kamar disimpan dengan `price_per_month` nol atau negatif
- **THEN** basis data menolak penyisipan

### Requirement: Pemilik Kost mengaktifkan tipe kamarnya sendiri

Pemilik Kost SHALL dapat menambah, mengubah, mengaktifkan, menonaktifkan, dan menghapus tipe kamar pada kost miliknya. Tipe kamar baru SHALL NOT tampil kepada publik sampai Pemilik Kost mengaktifkannya. Admin SHALL dapat menonaktifkan tipe kamar yang melanggar ketentuan.

#### Scenario: Pemilik mengaktifkan tipe kamar baru

- **WHEN** Pemilik Kost mengubah status tipe kamar dari `nonaktif` menjadi `aktif` pada kost berstatus `disetujui`
- **THEN** tipe kamar tersebut tampil pada halaman detail dan dihitung pada jumlah kamar tersedia

#### Scenario: Admin menonaktifkan tipe kamar yang melanggar

- **WHEN** Admin menonaktifkan sebuah tipe kamar
- **THEN** tipe kamar tersebut tidak tampil kepada publik sedangkan data lainnya tidak berubah

#### Scenario: Pemilik lain tidak dapat mengubah tipe kamar

- **WHEN** Pemilik Kost mengubah tipe kamar pada kost yang bukan miliknya
- **THEN** akses ditolak

### Requirement: Peraturan kost dan peraturan khusus tipe kamar dipilih dari master

Kost SHALL menyimpan pilihan peraturan pada `kost_rules` dari master `rules` ber-`scope` `kost`. Tipe kamar SHALL dapat menyimpan peraturan tambahan pada `room_type_rules` dari master `rules` ber-`scope` `kamar`. Peraturan khusus tipe kamar bersifat opsional.

#### Scenario: Kost tanpa peraturan khusus tetap tersimpan

- **WHEN** sebuah tipe kamar disimpan tanpa memilih peraturan kamar
- **THEN** tipe kamar tersimpan dan halaman detail tidak menampilkan bagian peraturan khusus

#### Scenario: Peraturan kost tampil pada setiap tipe kamar

- **WHEN** sebuah kost memiliki tiga tipe kamar aktif
- **THEN** peraturan kost tampil sekali pada halaman detail kost, bukan diulang pada setiap tipe kamar

### Requirement: Spesifikasi kamar disimpan per tipe kamar

Setiap baris `room_type_specifications` SHALL menyimpan `room_type_id`, `specification_id`, dan `value`. Satu tipe kamar SHALL NOT menyimpan spesifikasi yang sama dua kali.

#### Scenario: Spesifikasi ganda pada satu tipe kamar ditolak

- **WHEN** sebuah pasangan tipe kamar dan spesifikasi disimpan dua kali
- **THEN** basis data menolak pasangan kedua

### Requirement: Master spesifikasi dapat membatasi nilai pada pilihan baku

Baris `specifications` SHALL boleh menyimpan `options` berisi daftar nilai yang diizinkan. Bila `options` diisi, nilai pada `room_type_specifications` untuk spesifikasi itu SHALL salah satu dari daftar tersebut dan validasi aplikasi SHALL menolak nilai lain. Bila `options` kosong, nilai mengikuti `input_type`.

#### Scenario: Nilai di luar daftar ditolak

- **WHEN** sebuah tipe kamar menyimpan nilai yang tidak ada pada `options` spesifikasi
- **THEN** validasi menolak permintaan dan tidak ada nilai tersimpan

### Requirement: Dokumen izin disimpan per kost dan dipilih dari jenis yang ditetapkan

Setiap baris `kost_documents` SHALL menyimpan `kost_id`, `type`, dan `file_path` yang memuat path berkas privat. `type` SHALL berupa salah satu dari `domisili_usaha`, `izin_lingkungan`, `izin_kelurahan`, `nib`, atau `surat_pernyataan`. Berkas SHALL berformat PDF dengan ukuran paling besar 5 MB. Jenis `nib` dan `surat_pernyataan` SHALL wajib tersedia sebelum kost diajukan; tiga jenis lainnya bersifat opsional. Setiap jenis SHALL tersimpan paling banyak satu kali per kost.

#### Scenario: Kost tanpa NIB tidak dapat diajukan

- **WHEN** Pemilik Kost mengajukan kost tanpa dokumen berjenis `nib`
- **THEN** pengajuan ditolak dan pesan galat menempel pada kolom NIB

#### Scenario: Dokumen opsional boleh kosong

- **WHEN** Pemilik Kost mengajukan kost dengan NIB dan surat pernyataan saja
- **THEN** pengajuan diterima dan Admin melihat dua jenis dokumen yang belum diunggah

#### Scenario: Jenis dokumen ganda pada satu kost ditolak

- **WHEN** sebuah kost menyimpan dua dokumen berjenis sama
- **THEN** basis data menolak dokumen kedua

#### Scenario: Dokumen izin tidak dapat diakses publik

- **WHEN** pengguna tanpa sesi meminta berkas dokumen izin
- **THEN** permintaan ditolak

#### Scenario: Berkas selain PDF ditolak

- **WHEN** Pemilik Kost mengunggah berkas `jpg` atau `png` sebagai dokumen izin
- **THEN** unggahan ditolak dengan pesan galat pada kolom berkas

### Requirement: Hasil pencarian menampilkan satu kartu per kost

Setiap hasil pencarian SHALL berupa satu kartu per kost, bukan per tipe kamar. Kartu SHALL memuat foto utama, nama, kota, tipe kost, harga mulai dari tipe kamar aktif termurah, dan jumlah kamar tersedia sebagai penjumlahan `available_rooms` seluruh tipe kamar aktif. Filter rentang harga SHALL menyaring berdasarkan harga mulai kost, bukan keberadaan salah satu tipe kamar di dalam rentang.

#### Scenario: Harga mulai diambil dari tipe termurah yang aktif

- **WHEN** sebuah kost memiliki tipe aktif berharga 700000 dan 1200000 serta satu tipe nonaktif berharga 500000
- **THEN** kartu menampilkan harga mulai 700000

#### Scenario: Tipe kamar nonaktif tidak dihitung

- **WHEN** sebuah kost memiliki tipe aktif dengan `available_rooms` 2 dan tipe nonaktif dengan `available_rooms` 5
- **THEN** kartu menampilkan 2 kamar tersedia

#### Scenario: Kost tanpa tipe kamar aktif tidak tampil

- **WHEN** sebuah kost berstatus `disetujui` tidak memiliki satu pun tipe kamar aktif
- **THEN** kost tersebut tidak muncul pada hasil pencarian

#### Scenario: Filter ketersediaan menyaring kost bukan tipe

- **WHEN** pengguna mengaktifkan filter ketersediaan kamar
- **THEN** hasil hanya memuat kost yang memiliki minimal satu tipe kamar aktif dengan `available_rooms` lebih besar dari nol, dan setiap hasil tetap satu kartu per kost

#### Scenario: Filter harga memakai harga tipe kamar terkait

- **WHEN** pengguna memfilter rentang harga 500000 sampai 1000000 dan sebuah kost memiliki tipe aktif berharga 450000 dan 1200000
- **THEN** kost tersebut tidak muncul pada hasil karena harga mulai dari tipe kamar aktif termurahnya, 450000, berada di bawah rentang

#### Scenario: Filter harga mencakup harga mulai di batas rentang

- **WHEN** pengguna memfilter rentang harga 500000 sampai 1000000 dan sebuah kost memiliki tipe aktif berharga 500000 dan 1200000
- **THEN** kost tersebut muncul pada hasil dengan harga mulai 500000

### Requirement: Status verifikasi kost hanya berpindah lewat jalur yang sah

Perubahan `kosts.status` SHALL hanya terjadi lewat transisi berikut: `menunggu_verifikasi` menjadi `disetujui`, `menunggu_verifikasi` menjadi `ditolak`, `disetujui` menjadi `ditangguhkan`, `ditolak` menjadi `menunggu_verifikasi`, `disetujui` menjadi `nonaktif`, dan `nonaktif` menjadi `disetujui`. Transisi lain, termasuk mengaktifkan kost `ditangguhkan` oleh Pemilik Kost, SHALL ditolak.

#### Scenario: Pengajuan baru menuju disetujui

- **WHEN** Admin menyetujui kost berstatus `menunggu_verifikasi`
- **THEN** status berubah menjadi `disetujui` dan `reviewed_by` serta `reviewed_at` terisi

#### Scenario: Pengajuan baru menuju ditolak

- **WHEN** Admin menolak kost berstatus `menunggu_verifikasi` dengan alasan
- **THEN** status berubah menjadi `ditolak`, `status_reason` terisi, dan `reviewed_by` serta `reviewed_at` terisi

#### Scenario: Kost disetujui menuju ditangguhkan

- **WHEN** Admin menangguhkan kost berstatus `disetujui` dengan alasan
- **THEN** status berubah menjadi `ditangguhkan`, `status_reason` terisi, dan `reviewed_by` serta `reviewed_at` terisi

#### Scenario: Kost ditolak diajukan ulang

- **WHEN** Pemilik Kost mengajukan ulang kost berstatus `ditolak`
- **THEN** status berubah menjadi `menunggu_verifikasi` dan alasan penolakan lama kosong

#### Scenario: Kost disetujui dinonaktifkan dan diaktifkan

- **WHEN** Pemilik Kost menonaktifkan kost `disetujui` lalu mengaktifkannya kembali
- **THEN** status berubah menjadi `nonaktif` lalu kembali menjadi `disetujui`

#### Scenario: Transisi di luar jalur ditolak

- **WHEN** permintaan mengubah status kost `ditangguhkan` menjadi `disetujui` atau `nonaktif`
- **THEN** permintaan ditolak dan kolom status tidak berubah

#### Scenario: Kost ditangguhkan tidak dapat diaktifkan pemiliknya

- **WHEN** Pemilik Kost mencoba mengaktifkan kembali kost berstatus `ditangguhkan` miliknya
- **THEN** permintaan ditolak dan status kost tetap `ditangguhkan`

### Requirement: Persetujuan membersihkan alasan keputusan sebelumnya

Kost yang disetujui atau diajukan ulang SHALL tidak menyimpan alasan penolakan atau penangguhan lama; `status_reason` SHALL bernilai kosong dan peninjau sebelumnya dikosongkan setelah persetujuan atau pengajuan ulang berhasil.

#### Scenario: Alasan lama hilang setelah disetujui

- **WHEN** kost yang pernah ditolak dengan alasan kemudian disetujui Admin
- **THEN** `status_reason` pada kost tersebut kosong dan statusnya `disetujui`

#### Scenario: Alasan lama hilang setelah diajukan ulang

- **WHEN** kost yang ditolak mengajukan ulang
- **THEN** `status_reason`, `reviewed_by`, dan `reviewed_at` kembali kosong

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

Halaman detail SHALL menampilkan tombol `Hubungi Pemilik` yang membuka `wa.me` dengan draf pesan terisi otomatis berisi nama lengkap Customer yang login, nama kost, nama tipe kamar, harga sewa per bulan, dan URL halaman detail tipe kamar. Halaman SHALL NOT menawarkan pilihan Ajukan Sewa atau tombol kontak lain. Guest SHALL diarahkan ke halaman login dengan pengembalian ke halaman detail semula dan SHALL NOT menerima URL `wa.me`. Sistem SHALL hanya mengisi draf pesan tanpa mengirimkannya, sehingga pesan dikirim dan dapat diubah oleh Customer sebelum dikirim.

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

### Requirement: Permintaan hapus kost disimpan pada baris kost

Baris `kosts` SHALL menyimpan waktu permintaan hapus, alasan dari Pemilik Kost, dan alasan penolakan Admin sebagai kolom yang boleh kosong. Permintaan dianggap menunggu selama waktu permintaan terisi dan alasan penolakan kosong.

#### Scenario: Permintaan dicatat dengan alasannya

- **WHEN** Pemilik Kost mengajukan permintaan hapus dengan alasan
- **THEN** kolom waktu permintaan dan alasan permintaan terisi pada baris kost tersebut

#### Scenario: Permintaan tanpa alasan diterima

- **WHEN** Pemilik Kost mengajukan permintaan hapus tanpa alasan
- **THEN** waktu permintaan terisi dan kolom alasan tetap kosong

#### Scenario: Permintaan dibatalkan mengosongkan kolom

- **WHEN** Pemilik Kost membatalkan permintaan hapus
- **THEN** kolom waktu permintaan dan alasan permintaan kembali kosong
