# kost-verification Specification

## Purpose

Memberi Admin satu tempat untuk menelusuri seluruh pengajuan kost, menyaringnya menurut status dan tanggal pengajuan, lalu memeriksa isi pengajuan beserta kelengkapan dokumen izin sebelum memutuskan hasil verifikasi.

## Requirements

### Requirement: Halaman verifikasi hanya dapat dibuka Admin

Halaman master dan detail verifikasi kost SHALL hanya dapat dibuka akun yang sudah masuk, sudah terverifikasi sesuai perannya, dan memegang peran `admin`. Permintaan oleh pengguna dengan peran lain, pengguna tanpa peran, maupun tamu SHALL ditolak tanpa mengirimkan isi halaman.

#### Scenario: Admin membuka halaman master

- **WHEN** akun Admin terverifikasi membuka `/admin/kosts`
- **THEN** permintaan dijawab tanpa galat dan tabel kost ditampilkan

#### Scenario: Admin membuka halaman detail

- **WHEN** akun Admin terverifikasi membuka `/admin/kosts/{kost}`
- **THEN** permintaan dijawab tanpa galat dan data pengajuan kost tersebut ditampilkan

#### Scenario: Peran lain ditolak

- **WHEN** akun Customer atau Pemilik Kost membuka `/admin/kosts` maupun `/admin/kosts/{kost}`
- **THEN** permintaan ditolak dengan status 403 tanpa prop halaman

#### Scenario: Tamu dialihkan ke halaman masuk

- **WHEN** pengunjung yang belum masuk membuka `/admin/kosts`
- **THEN** pengguna dialihkan ke halaman masuk

### Requirement: Master menampilkan seluruh kost berpaginasi sepuluh baris

Halaman master SHALL menampilkan seluruh kost yang belum dihapus secara lunak tanpa memandang statusnya, sepuluh baris per halaman, terurut dari pengajuan terbaru. Setiap baris SHALL memuat nomor urut, nama kost, nama pemilik, status verifikasi, tanggal pengajuan, dan penanda bila permintaan hapusnya menunggu, serta menyediakan tautan menuju halaman detail kost tersebut.

#### Scenario: Halaman memuat sepuluh baris

- **WHEN** basis data berisi dua puluh lima kost dan Admin membuka halaman pertama
- **THEN** halaman menampilkan sepuluh baris dan navigasi menuju tiga halaman

#### Scenario: Seluruh status tampil tanpa filter

- **WHEN** Admin membuka halaman master tanpa memilih filter apa pun
- **THEN** kost berstatus `menunggu_verifikasi`, `disetujui`, `ditolak`, `ditangguhkan`, dan `nonaktif` sama-sama dapat muncul

#### Scenario: Tidak ada query string berarti tanpa filter

- **WHEN** Admin membuka `/admin/kosts` tanpa parameter apa pun
- **THEN** halaman memakai filter kosong dan menampilkan kost dari semua status

#### Scenario: Urutan dari pengajuan terbaru

- **WHEN** Admin membuka halaman pertama tanpa filter
- **THEN** baris teratas adalah kost dengan tanggal pengajuan paling akhir

#### Scenario: Kost terhapus lunak tidak tampil

- **WHEN** sebuah kost dihapus secara lunak
- **THEN** kost tersebut tidak muncul pada tabel maupun dihitung dalam jumlah baris

#### Scenario: Baris menampilkan permintaan hapus

- **WHEN** sebuah kost memiliki permintaan hapus yang menunggu
- **THEN** baris kost tersebut menampilkan penanda permintaan hapus

#### Scenario: Baris menuju detail

- **WHEN** Admin memilih satu baris kost pada tabel
- **THEN** halaman detail kost tersebut ditampilkan

### Requirement: Master dapat disaring menurut status pengajuan

Halaman master SHALL menyediakan penyaring status yang menerima nilai `menunggu_verifikasi`, `disetujui`, `ditolak`, `ditangguhkan`, `nonaktif`, atau tanpa penyaring. Nilai di luar daftar itu SHALL diabaikan sehingga halaman tetap tampil tanpa galat.

#### Scenario: Filter status menyempitkan tabel

- **WHEN** Admin memilih status `menunggu_verifikasi`
- **THEN** tabel hanya memuat kost berstatus `menunggu_verifikasi` dan jumlah baris mengikuti hasil saringan

#### Scenario: Filter status dikosongkan

- **WHEN** Admin menghapus pilihan status
- **THEN** tabel kembali memuat kost dari semua status

#### Scenario: Nilai status tidak dikenal

- **WHEN** permintaan menyertakan status di luar lima nilai yang sah
- **THEN** halaman tetap dijawab tanpa galat dan penyaring itu tidak diterapkan

### Requirement: Master dapat disaring menurut rentang tanggal pengajuan

Halaman master SHALL menyediakan penyaring tanggal awal dan tanggal akhir yang membandingkan tanggal pengajuan kost, dan SHALL mengabaikan batas yang tidak diisi. Nilai yang tidak dapat diurai sebagai tanggal `Y-m-d` SHALL diabaikan seperti batas yang tidak diisi. Nilai yang dikembalikan pada prop `filters` SHALL sudah dibersihkan. Bila tanggal awal lebih akhir daripada tanggal akhir, halaman SHALL tetap dijawab tanpa galat dan tabel SHALL menampilkan keadaan kosong.

#### Scenario: Hanya batas awal diisi

- **WHEN** Admin mengisi tanggal awal 1 Desember 2026 dan membiarkan tanggal akhir kosong
- **THEN** tabel hanya memuat kost yang diajukan pada atau setelah tanggal tersebut

#### Scenario: Kedua batas diisi

- **WHEN** Admin mengisi tanggal awal dan tanggal akhir
- **THEN** tabel hanya memuat kost yang tanggal pengajuannya berada di antara kedua batas tersebut, termasuk kedua batasnya

#### Scenario: Tanpa batas tanggal

- **WHEN** Admin tidak mengisi kedua kolom tanggal
- **THEN** tidak ada penyaringan tanggal yang diterapkan

#### Scenario: Nilai tanggal tidak sah diabaikan

- **WHEN** permintaan menyertakan `dari=bukan-tanggal`
- **THEN** halaman dijawab dengan status 200, seluruh kost tampil, dan prop `filters` tidak memuat nilai rusak tersebut

#### Scenario: Batas awal lebih akhir daripada batas akhir

- **WHEN** Admin mengisi tanggal awal setelah tanggal akhir
- **THEN** halaman tetap dijawab tanpa galat dan tabel menampilkan keadaan kosong

### Requirement: Penyaring dan halaman bertahan pada URL

Nilai penyaring status, tanggal awal, dan tanggal akhir SHALL ikut terbawa pada tautan navigasi halaman, sehingga berpindah halaman tidak menghilangkan saringan yang sedang aktif.

#### Scenario: Berpindah halaman mempertahankan saringan

- **WHEN** Admin menyaring status `ditolak` lalu membuka halaman kedua
- **THEN** halaman kedua tetap hanya memuat kost berstatus `ditolak`

#### Scenario: Tautan halaman memuat nilai saringan

- **WHEN** Admin menyaring tanggal pengajuan lalu menyalin tautan navigasi halaman
- **THEN** tautan yang disalin memuat nilai tanggal tersebut

### Requirement: Detail menampilkan data pengajuan kost

Halaman detail SHALL menampilkan data yang diinput Pemilik Kost: nama, tipe, kota, alamat lengkap, deskripsi bila terisi, titik lokasi, fasilitas umum, peraturan kost, foto bangunan, nama dan kontak pemilik, status verifikasi, serta tanggal pengajuan.

#### Scenario: Detail memuat identitas dan kontak pemilik

- **WHEN** Admin membuka detail sebuah kost
- **THEN** halaman menampilkan nama, tipe, kota, alamat, nama pemilik, dan nomor WhatsApp pemilik kost tersebut

#### Scenario: Deskripsi kosong

- **WHEN** kost diajukan tanpa deskripsi
- **THEN** halaman detail tetap tampil tanpa bagian deskripsi berisi teks kosong

#### Scenario: Fasilitas dan peraturan tampil

- **WHEN** kost memilih dua fasilitas umum dan satu peraturan kost
- **THEN** halaman detail menampilkan kedua fasilitas dan peraturan tersebut

#### Scenario: Foto bangunan tampil

- **WHEN** kost memiliki tiga foto bangunan
- **THEN** halaman detail menampilkan ketiga foto tersebut

#### Scenario: Titik lokasi dapat dibaca

- **WHEN** Admin membuka detail kost yang memiliki koordinat
- **THEN** halaman menampilkan titik lokasi kost pada peta

#### Scenario: Kunci peta atau koordinat tidak tersedia

- **WHEN** `geoapifyKey` kosong atau koordinat kost null
- **THEN** halaman detail tetap tampil tanpa bagian peta

### Requirement: Detail menampilkan lima slot dokumen izin dengan penanda wajib

Halaman detail SHALL menampilkan kelima jenis dokumen izin — `domisili_usaha`, `izin_lingkungan`, `izin_kelurahan`, `nib`, dan `surat_pernyataan` — beserta status terunggah atau belum. Slot `nib` dan `surat_pernyataan` SHALL ditandai wajib, dan slot wajib yang belum terunggah SHALL ditandai sebagai kekurangan agar Admin dapat melihatnya tanpa menebak.

#### Scenario: Dokumen terunggah dapat dibuka

- **WHEN** Admin membuka detail kost yang memiliki dokumen `nib`
- **THEN** halaman menyediakan tautan menuju berkas NIB tersebut

#### Scenario: Dokumen opsional kosong ditampilkan

- **WHEN** kost hanya mengunggah `nib` dan `surat_pernyataan`
- **THEN** ketiga slot opsional tampil sebagai belum terunggah tanpa ditandai kekurangan

#### Scenario: Dokumen wajib kosong ditandai

- **WHEN** sebuah kost belum memiliki berkas `surat_pernyataan`
- **THEN** slot surat pernyataan tampil sebagai kekurangan yang perlu diperiksa Admin

### Requirement: Tautan dokumen izin hanya berlaku sementara

Tautan berkas dokumen izin SHALL berupa tautan bertanda tangan yang kedaluwarsa setelah sepuluh menit, dan permintaan atas tautan tanpa tanda tangan yang sah maupun tautan kedaluwarsa SHALL ditolak tanpa mengirimkan isi berkas.

#### Scenario: Tautan kedaluwarsa ditolak

- **WHEN** tautan dokumen dibuka setelah sepuluh menit berlalu
- **THEN** permintaan ditolak dan isi berkas tidak dikirimkan

#### Scenario: Tautan tanpa tanda tangan ditolak

- **WHEN** pengguna mencoba membuka path dokumen tanpa tanda tangan yang sah
- **THEN** permintaan ditolak dan isi berkas tidak dikirimkan

#### Scenario: Tautan baru dibuka dalam masa berlaku

- **WHEN** Admin membuka tautan dokumen yang baru dibentuk pada halaman detail
- **THEN** berkas dokumen dikirimkan

### Requirement: Detail menampilkan riwayat tinjauan bila sudah ada

Halaman detail SHALL menampilkan nama Admin peninjau, waktu tinjauan, dan alasan penolakan atau penangguhan ketika kost sudah pernah diproses, dan SHALL tidak menampilkan bagian riwayat itu ketika kost belum pernah diproses.

#### Scenario: Kost belum diproses

- **WHEN** Admin membuka detail kost berstatus `menunggu_verifikasi` yang belum pernah ditinjau
- **THEN** halaman tidak menampilkan peninjau, waktu tinjauan, maupun alasan

#### Scenario: Kost sudah ditolak

- **WHEN** Admin membuka detail kost berstatus `ditolak` dengan alasan terisi
- **THEN** halaman menampilkan nama peninjau, waktu tinjauan, dan alasan penolakan tersebut

### Requirement: Keputusan verifikasi hanya dapat dilakukan Admin

Ketiga route keputusan verifikasi SHALL hanya menerima permintaan dari akun yang sudah masuk, sudah terverifikasi sesuai perannya, dan memegang peran `admin`. Permintaan oleh peran lain, akun tanpa peran, akun nonaktif, maupun tamu SHALL ditolak tanpa mengubah status kost.

#### Scenario: Admin memutuskan pengajuan

- **WHEN** akun Admin terverifikasi mengirim permintaan menyetujui sebuah kost berstatus `menunggu_verifikasi`
- **THEN** permintaan diproses dan status kost berubah

#### Scenario: Peran lain ditolak

- **WHEN** akun Customer atau Pemilik Kost mengirim permintaan menyetujui, menolak, atau menangguhkan kost
- **THEN** permintaan ditolak dengan status 403 dan status kost tidak berubah

#### Scenario: Tamu dialihkan ke halaman masuk

- **WHEN** pengunjung yang belum masuk mengirim permintaan keputusan verifikasi
- **THEN** pengguna dialihkan ke halaman masuk dan tidak ada kost yang berubah

#### Scenario: Akun Admin nonaktif ditolak

- **WHEN** akun berperan `admin` yang sudah dinonaktifkan mengirim permintaan keputusan verifikasi
- **THEN** permintaan ditolak dan status kost tidak berubah

### Requirement: Admin menyetujui kost sehingga tampil kepada publik

Menyetujui SHALL mengubah status kost dari `menunggu_verifikasi` menjadi `disetujui` serta mencatat Admin peninjau dan waktu tinjauan. Kolom alasan SHALL dikembalikan menjadi kosong agar alasan penolakan sebelumnya tidak tertinggal.

#### Scenario: Kost disetujui menjadi tayang

- **WHEN** Admin menyetujui kost berstatus `menunggu_verifikasi` milik Pemilik Kost aktif
- **THEN** status kost menjadi `disetujui` dan kost tersebut dapat muncul pada daftar publik

#### Scenario: Peninjau dan waktu tercatat

- **WHEN** Admin menyetujui sebuah kost
- **THEN** `reviewed_by` memuat Admin tersebut dan `reviewed_at` memuat waktu keputusan

#### Scenario: Alasan lama dibersihkan

- **WHEN** Admin menyetujui kost yang sebelumnya pernah ditolak dan memiliki alasan
- **THEN** `status_reason` pada kost tersebut kembali kosong

#### Scenario: Persetujuan tidak diperlukan tanpa pengajuan

- **WHEN** Admin mengirim permintaan menyetujui kost yang sudah berstatus `disetujui`
- **THEN** permintaan ditolak dan data kost tidak berubah

### Requirement: Admin menolak kost dengan alasan wajib

Menolak SHALL mengubah status kost dari `menunggu_verifikasi` menjadi `ditolak`, menyimpan alasan penolakan, serta mencatat Admin peninjau dan waktu tinjauan. Alasan SHALL wajib diisi dan panjangnya antara 10 sampai 500 karakter.

#### Scenario: Penolakan dengan alasan tersimpan

- **WHEN** Admin menolak kost berstatus `menunggu_verifikasi` dengan alasan yang sah
- **THEN** status kost menjadi `ditolak`, `status_reason` memuat alasan tersebut, dan peninjau beserta waktunya tercatat

#### Scenario: Penolakan tanpa alasan ditolak validasi

- **WHEN** Admin menolak kost tanpa menyertakan alasan
- **THEN** permintaan ditolak dengan galat validasi pada kolom alasan dan status kost tidak berubah

#### Scenario: Alasan terlalu pendek ditolak validasi

- **WHEN** Admin menolak kost dengan alasan kurang dari 10 karakter
- **THEN** permintaan ditolak dengan galat validasi pada kolom alasan dan status kost tidak berubah

#### Scenario: Penolakan atas kost yang sudah diputuskan

- **WHEN** Admin menolak kost yang statusnya bukan `menunggu_verifikasi`
- **THEN** permintaan ditolak dan data kost tidak berubah

### Requirement: Admin menangguhkan kost yang sudah disetujui

Menangguhkan SHALL mengubah status kost dari `disetujui` menjadi `ditangguhkan`, menyimpan alasan penangguhan, serta mencatat Admin peninjau dan waktu tinjauan. Alasan SHALL wajib diisi dan panjangnya antara 10 sampai 500 karakter.

#### Scenario: Kost ditangguhkan hilang dari publik

- **WHEN** Admin menangguhkan kost berstatus `disetujui` dengan alasan yang sah
- **THEN** status kost menjadi `ditangguhkan`, `status_reason` memuat alasan tersebut, dan kost tersebut tidak lagi tampil kepada publik

#### Scenario: Penangguhan tanpa alasan ditolak validasi

- **WHEN** Admin menangguhkan kost tanpa menyertakan alasan
- **THEN** permintaan ditolak dengan galat validasi pada kolom alasan dan status kost tidak berubah

#### Scenario: Kost yang belum disetujui tidak dapat ditangguhkan

- **WHEN** Admin menangguhkan kost berstatus `menunggu_verifikasi`, `ditolak`, atau `nonaktif`
- **THEN** permintaan ditolak dan data kost tidak berubah

#### Scenario: Pemilik Kost tidak dapat mencabut penangguhan

- **WHEN** Pemilik Kost mencoba mengubah status kost `ditangguhkan` miliknya menjadi aktif
- **THEN** permintaan ditolak dan status kost tetap `ditangguhkan`

### Requirement: Keputusan ditolak bila status kost sudah berubah

Setiap keputusan SHALL diperiksa terhadap status kost saat permintaan diproses. Bila status tidak lagi sesuai dengan status asal yang disyaratkan, permintaan SHALL ditolak dengan pesan galat yang dapat dibaca Admin, dan tidak ada kolom kost yang berubah.

#### Scenario: Dua Admin memutuskan kost yang sama

- **WHEN** Admin pertama menyetujui sebuah kost lalu Admin kedua menolak kost yang sama
- **THEN** permintaan Admin kedua ditolak, status `disetujui` tetap, dan alasan penolakan tidak tersimpan

#### Scenario: Pesan galat menyebut status sudah berubah

- **WHEN** keputusan ditolak karena status asal tidak sesuai
- **THEN** Admin menerima pesan galat yang menyatakan status kost sudah berubah

### Requirement: Keputusan verifikasi meninggalkan notifikasi bagi Pemilik Kost

Setiap keputusan yang berhasil SHALL menulis satu baris notifikasi in-app bagi Pemilik Kost pemilik kost tersebut, dengan jenis yang menandai keputusannya dan rujukan ke kost yang bersangkutan. Bila keputusan ditolak, SHALL NOT ada baris notifikasi yang ditulis.

#### Scenario: Notifikasi persetujuan dibuat

- **WHEN** Admin menyetujui sebuah kost
- **THEN** satu baris notifikasi baru tercatat bagi Pemilik Kost pemilik kost tersebut dan merujuk ke kost itu

#### Scenario: Notifikasi penolakan dibuat

- **WHEN** Admin menolak sebuah kost
- **THEN** satu baris notifikasi baru tercatat bagi Pemilik Kost pemilik kost tersebut

#### Scenario: Notifikasi penangguhan dibuat

- **WHEN** Admin menangguhkan sebuah kost
- **THEN** satu baris notifikasi baru tercatat bagi Pemilik Kost pemilik kost tersebut

#### Scenario: Keputusan gagal tidak menulis notifikasi

- **WHEN** permintaan keputusan ditolak karena status asal tidak sesuai
- **THEN** tidak ada baris notifikasi yang ditulis

### Requirement: Halaman master verifikasi tetap baca-saja

Tabel pada halaman master `/admin/kosts` SHALL NOT menyediakan kendali yang mengubah status kost; seluruh keputusan SHALL dikerjakan dari halaman detail satu kost. Halaman detail SHALL menyediakan kendali sesuai status kost saat itu: Setujui dan Tolak untuk `menunggu_verifikasi`, Tangguhkan untuk `disetujui`, dan tidak ada kendali keputusan untuk status lainnya.

#### Scenario: Tabel master tanpa kendali perubahan

- **WHEN** Admin membuka halaman master `/admin/kosts`
- **THEN** halaman tidak menampilkan tombol yang mengubah status kost

#### Scenario: Kendali detail mengikuti status

- **WHEN** Admin membuka detail kost berstatus `menunggu_verifikasi`
- **THEN** halaman menampilkan kendali Setujui dan Tolak, serta tidak menampilkan kendali Tangguhkan

#### Scenario: Kost ditangguhkan tanpa kendali keputusan

- **WHEN** Admin membuka detail kost berstatus `ditangguhkan`
- **THEN** halaman tidak menampilkan kendali keputusan apa pun

### Requirement: Master dapat disaring menurut permintaan hapus

Halaman master SHALL menerima penyaring permintaan hapus bernilai `1` untuk menampilkan hanya kost dengan permintaan menunggu, dan mengabaikan nilai lain. Penyaring SHALL dapat digabung dengan penyaring status dan tanggal, serta bertahan pada tautan paginasi.

#### Scenario: Hanya permintaan menunggu tampil

- **WHEN** Admin membuka master dengan `permintaan_hapus=1`
- **THEN** tabel hanya memuat kost yang permintaan hapusnya belum diputuskan

#### Scenario: Penyaring digabung status

- **WHEN** Admin membuka master dengan `permintaan_hapus=1` dan `status=disetujui`
- **THEN** tabel hanya memuat kost `disetujui` yang permintaan hapusnya menunggu

#### Scenario: Nilai penyaring lain diabaikan

- **WHEN** Admin membuka master dengan `permintaan_hapus=0`
- **THEN** tidak ada penyaringan permintaan hapus yang diterapkan dan halaman tampil tanpa galat
