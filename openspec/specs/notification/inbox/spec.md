# notification/inbox Specification

## Purpose

Menyediakan tempat membaca notifikasi in-app milik sendiri bagi Customer, Pemilik Kost, dan Admin — daftar berpaginasi dengan penanda belum dibaca, penandaan baca per baris maupun menyeluruh, ringkasan belum dibaca pada lonceng header aplikasi maupun navbar publik, dan pemberitahuan toast saat notifikasi baru tiba selama aplikasi terbuka.

## Requirements

### Requirement: Halaman notifikasi menampilkan notifikasi milik pengguna yang sedang masuk

Pengguna yang sudah masuk dan terverifikasi SHALL dapat membuka `/notifications` dan melihat notifikasi miliknya saja, terurut dari yang terbaru, dengan penanda belum dibaca pada baris yang `read_at`-nya kosong. Halaman SHALL membagi hasil per halaman. Notifikasi milik pengguna lain SHALL NOT ikut tampil maupun terhitung.

#### Scenario: Halaman menampilkan notifikasi sendiri

- **WHEN** pengguna membuka `/notifications` dan ia memiliki tiga notifikasi, satu di antaranya belum dibaca
- **THEN** halaman menampilkan ketiga baris terbaru lebih dulu dan tepat satu baris ditandai belum dibaca

#### Scenario: Notifikasi pengguna lain tidak tampil

- **WHEN** pengguna membuka `/notifications` sementara pengguna lain memiliki notifikasi
- **THEN** halaman hanya memuat notifikasi milik pengguna yang membuka halaman

#### Scenario: Tamu tidak dapat membuka halaman

- **WHEN** pengunjung yang belum masuk membuka `/notifications`
- **THEN** pengguna dialihkan ke halaman masuk

#### Scenario: Halaman tanpa notifikasi

- **WHEN** pengguna membuka `/notifications` dan belum memiliki notifikasi
- **THEN** halaman tetap tampil tanpa galat dan menampilkan keadaan kosong

### Requirement: Membuka satu notifikasi menandainya dibaca lalu mengarahkan ke rujukannya

Membuka satu notifikasi SHALL mengisi `read_at` notifikasi tersebut lalu mengarahkan ke halaman rujukannya. Notifikasi berkaitan kost SHALL mengarahkan Admin ke halaman detail verifikasi dan Pemilik Kost ke daftar kost miliknya; notifikasi tanpa rujukan SHALL kembali ke halaman notifikasi. Permintaan menandai notifikasi milik pengguna lain SHALL ditolak dan SHALL NOT mengubah `read_at` notifikasi tersebut.

#### Scenario: Menandai notifikasi sendiri

- **WHEN** pengguna membuka sebuah notifikasi belum dibaca miliknya
- **THEN** `read_at` notifikasi itu terisi dan halaman berpindah ke rujukannya

#### Scenario: Notifikasi kost mengarah ke daftar kost

- **WHEN** Pemilik Kost membuka notifikasi yang merujuk sebuah kost
- **THEN** halaman berpindah ke daftar kost miliknya

#### Scenario: Notifikasi aduan mengarah ke detail aduan

- **WHEN** pengguna membuka notifikasi yang merujuk sebuah aduan miliknya
- **THEN** halaman berpindah ke detail aduan tersebut

#### Scenario: Notifikasi kost mengarah ke detail verifikasi Admin

- **WHEN** Admin membuka notifikasi yang merujuk sebuah kost
- **THEN** halaman berpindah ke detail verifikasi kost tersebut

#### Scenario: Notifikasi tanpa rujukan

- **WHEN** pengguna membuka notifikasi yang tidak merujuk apa pun
- **THEN** `read_at` terisi dan halaman kembali ke daftar notifikasi

#### Scenario: Menandai notifikasi pengguna lain ditolak

- **WHEN** pengguna meminta penandaan atas notifikasi milik pengguna lain
- **THEN** permintaan dijawab dengan galat dan `read_at` notifikasi tersebut tetap kosong

#### Scenario: Notifikasi yang sudah dibaca tidak berubah waktunya

- **WHEN** pengguna membuka notifikasi yang `read_at`-nya sudah terisi
- **THEN** `read_at` yang lama dipertahankan dan halaman tetap berpindah ke rujukannya

### Requirement: Halaman notifikasi menyediakan penandaan semua notifikasi dibaca

Halaman notifikasi SHALL menyediakan satu kendali yang menandai seluruh notifikasi belum dibaca milik pengguna yang sedang masuk sebagai dibaca, dan SHALL NOT menyentuh notifikasi milik pengguna lain.

#### Scenario: Tandai semua dibaca

- **WHEN** pengguna menekan kendali "Tandai semua dibaca" sementara ia memiliki lima notifikasi belum dibaca
- **THEN** kelima notifikasi tersebut terisi `read_at` dan penanda belum dibaca hilang dari daftar

#### Scenario: Penandaan menyeluruh tidak menyentuh pengguna lain

- **WHEN** pengguna menekan kendali "Tandai semua dibaca"
- **THEN** notifikasi belum dibaca milik pengguna lain tetap bernilai kosong pada `read_at`

#### Scenario: Tandai semua tanpa notifikasi belum dibaca

- **WHEN** pengguna menekan kendali "Tandai semua dibaca" sementara tidak ada notifikasi belum dibaca miliknya
- **THEN** permintaan dijawab tanpa galat dan daftar tidak berubah

### Requirement: Lonceng header menampilkan jumlah notifikasi belum dibaca

Header aplikasi dan navbar publik SHALL menampilkan lonceng berisi jumlah notifikasi belum dibaca milik pengguna yang sedang masuk, beserta daftar beberapa notifikasi terbaru dan tautan menuju `/notifications`. Jumlah tersebut SHALL turun setelah notifikasi dibaca. Pengguna tanpa notifikasi belum dibaca SHALL melihat lonceng tanpa angka. Lonceng SHALL NOT menjadi menu keempat navbar publik.

#### Scenario: Jumlah belum dibaca tampil

- **WHEN** Pemilik Kost membuka halaman yang memakai header aplikasi dan memiliki dua notifikasi belum dibaca
- **THEN** lonceng menampilkan angka dua

#### Scenario: Customer melihat lonceng di navbar publik

- **WHEN** Customer yang memiliki dua notifikasi belum dibaca membuka halaman landing
- **THEN** navbar publik menampilkan lonceng dengan angka dua

#### Scenario: Jumlah turun setelah dibaca

- **WHEN** pengguna menandai satu dari dua notifikasi belum dibaca sebagai dibaca
- **THEN** lonceng menampilkan angka satu

#### Scenario: Tanpa notifikasi belum dibaca

- **WHEN** pengguna dengan seluruh notifikasi sudah dibaca membuka halaman berheader
- **THEN** lonceng tampil tanpa angka penanda

#### Scenario: Daftar singkat dan tautan halaman penuh

- **WHEN** pengguna membuka lonceng yang memuat lebih dari lima notifikasi terbaru
- **THEN** daftar singkat memuat lima notifikasi terbaru dan tersedia tautan menuju `/notifications`

#### Scenario: Tamu tidak melihat lonceng

- **WHEN** pengunjung yang belum masuk membuka navbar publik
- **THEN** lonceng tidak dirender

### Requirement: Notifikasi baru dimunculkan sebagai toast selama aplikasi terbuka

Selama halaman yang memuat lonceng notifikasi terbuka, sistem SHALL memeriksa notifikasi belum dibaca secara berkala dan memunculkan toast untuk setiap notifikasi yang belum pernah ditampilkan pada sesi tersebut. Pemeriksaan SHALL berhenti saat tab tidak terlihat dan SHALL berjalan lagi saat tab kembali terlihat. Notifikasi yang sudah ditampilkan pada sesi yang sama SHALL NOT dimunculkan ulang setelah halaman dimuat ulang.

#### Scenario: Notifikasi baru memunculkan toast

- **WHEN** sebuah notifikasi baru ditulis bagi pengguna yang sedang membuka halaman berlonceng
- **THEN** pada pemeriksaan berikutnya toast berisi pesan notifikasi tersebut muncul

#### Scenario: Customer menerima toast tanggapan aduan

- **WHEN** Admin menanggapi aduan Customer sementara Customer membuka halaman landing atau halaman publik lain
- **THEN** pada pemeriksaan berikutnya toast berisi pesan notifikasi tanggapan muncul

#### Scenario: Toast tidak berulang

- **WHEN** halaman dimuat ulang setelah sebuah notifikasi sudah ditampilkan sebagai toast pada sesi yang sama
- **THEN** notifikasi tersebut tidak lagi dimunculkan sebagai toast

#### Scenario: Pemeriksaan berhenti saat tab tersembunyi

- **WHEN** tab halaman berlonceng tidak terlihat
- **THEN** tidak ada pemeriksaan notifikasi baru sampai tab kembali terlihat

#### Scenario: Pemeriksaan berjalan lagi saat tab kembali terlihat

- **WHEN** tab halaman berlonceng kembali terlihat setelah beberapa saat tersembunyi
- **THEN** pemeriksaan notifikasi berjalan lagi tanpa menunggu satu interval penuh

### Requirement: Menu pengguna menyediakan jalan menuju halaman notifikasi

Menu pengguna pada header aplikasi dan navbar publik SHALL memuat item "Notifikasi" yang mengarah ke `/notifications`, berdampingan dengan item navigasi lain yang sudah ada, dan hanya tampil bagi pengguna yang sudah masuk.

#### Scenario: Item notifikasi tersedia

- **WHEN** Pemilik Kost atau Admin membuka menu pengguna
- **THEN** menu memuat item "Notifikasi" yang menuju `/notifications`

#### Scenario: Item notifikasi tersedia untuk Customer

- **WHEN** Customer membuka menu pengguna pada navbar publik
- **THEN** menu memuat item "Notifikasi" yang menuju `/notifications`

#### Scenario: Item hanya untuk pengguna masuk

- **WHEN** menu pengguna tidak ditampilkan karena tidak ada pengguna yang masuk
- **THEN** item "Notifikasi" tidak dirender

### Requirement: Halaman notifikasi Customer memakai bingkai publik

Halaman `/notifications` bagi Customer SHALL memakai navbar publik beserta lonceng notifikasi dan menu penggunanya, bukan sidebar aplikasi. Pemilik Kost dan Admin SHALL tetap melihat halaman tersebut dengan header aplikasi.

#### Scenario: Customer membuka halaman notifikasi

- **WHEN** Customer membuka `/notifications`
- **THEN** halaman menampilkan daftar notifikasi dalam bingkai navbar publik dengan lonceng dan item menu Notifikasi

#### Scenario: Pemilik Kost dan Admin tetap memakai header aplikasi

- **WHEN** Pemilik Kost atau Admin membuka `/notifications`
- **THEN** halaman menampilkan daftar notifikasi dalam bingkai aplikasi dengan header aplikasi

#### Scenario: Customer membuka notifikasi tanggapan aduan

- **WHEN** Customer menekan notifikasi `aduan_diperbarui` miliknya di halaman `/notifications`
- **THEN** `read_at` terisi dan halaman berpindah ke detail aduan tersebut

### Requirement: Tanggapan aduan menghasilkan notifikasi bagi pengadu

Ketika Admin menyimpan tanggapan atas sebuah aduan, sistem SHALL menulis satu baris `notifications` bagi pengadu dengan jenis `aduan_diperbarui`, pesan yang menyebut judul aduan dan status barunya, rujukan jenis `complaint` beserta identitas aduan, dan `read_at` kosong. Notifikasi SHALL hanya ditulis bagi pengadu, bukan bagi Admin atau pengguna lain.

#### Scenario: Notifikasi tanggapan tercatat

- **WHEN** Admin menanggapi sebuah aduan berstatus `baru` menjadi `diproses`
- **THEN** satu notifikasi baru tercatat bagi pengadu dengan jenis `aduan_diperbarui`

#### Scenario: Pesan menyebut judul dan status

- **WHEN** notifikasi tanggapan dibuat untuk aduan berjudul "Kost tidak sesuai foto" dengan status `selesai`
- **THEN** pesan notifikasi memuat judul aduan dan status `selesai`

#### Scenario: Notifikasi merujuk aduan

- **WHEN** notifikasi tanggapan dibuat
- **THEN** `reference_type` bernilai `complaint` dan `reference_id` bernilai identitas aduan tersebut

#### Scenario: Notifikasi belum dibaca saat dibuat

- **WHEN** notifikasi tanggapan baru tercatat
- **THEN** `read_at` pada baris tersebut kosong

### Requirement: Pengajuan kost menghasilkan notifikasi bagi Admin

Ketika kost diajukan atau diajukan ulang, sistem SHALL menulis satu baris `notifications` bagi setiap Admin aktif dengan jenis `pengajuan_kost`, pesan yang menyebut nama kost dan bahwa kost menunggu verifikasi, rujukan jenis `kost` beserta identitas kost, dan `read_at` kosong. Notifikasi SHALL NOT ditulis bagi Pemilik Kost atau peran lain.

#### Scenario: Pengajuan baru memberi tahu Admin

- **WHEN** Pemilik Kost mengajukan kost baru
- **THEN** setiap Admin aktif menerima satu notifikasi `pengajuan_kost`

#### Scenario: Pengajuan ulang memberi tahu Admin

- **WHEN** Pemilik Kost mengajukan ulang kost berstatus `ditolak`
- **THEN** setiap Admin aktif menerima satu notifikasi `pengajuan_kost` untuk kost tersebut

#### Scenario: Pemilik tidak menerima notifikasi pengajuan

- **WHEN** kost baru diajukan
- **THEN** tidak ada notifikasi pengajuan yang ditulis bagi pemilik kost tersebut

#### Scenario: Admin nonaktif tidak menerima

- **WHEN** sebuah kost diajukan sementara ada Admin yang akunnya nonaktif
- **THEN** Admin nonaktif tersebut tidak menerima notifikasi

### Requirement: Permintaan hapus kost menghasilkan notifikasi bagi Admin

Ketika Pemilik Kost mengajukan permintaan hapus, sistem SHALL menulis satu baris `notifications` bagi setiap Admin aktif dengan jenis `permintaan_hapus_kost`, pesan yang menyebut nama kost beserta alasannya bila ada, rujukan jenis `kost`, dan `read_at` kosong.

#### Scenario: Admin menerima permintaan hapus

- **WHEN** Pemilik Kost mengajukan permintaan hapus sebuah kost
- **THEN** setiap Admin aktif menerima satu notifikasi `permintaan_hapus_kost`

#### Scenario: Pesan memuat alasan

- **WHEN** permintaan hapus diajukan dengan alasan
- **THEN** pesan notifikasi memuat alasan tersebut

#### Scenario: Permintaan tanpa alasan tetap memberi tahu

- **WHEN** permintaan hapus diajukan tanpa alasan
- **THEN** notifikasi tetap ditulis dengan pesan yang menyebut nama kost

### Requirement: Keputusan permintaan hapus menghasilkan notifikasi bagi Pemilik Kost

Ketika Admin memutuskan permintaan hapus, sistem SHALL menulis satu baris `notifications` bagi Pemilik Kost pemilik kost tersebut dengan rujukan jenis `kost`, `read_at` kosong, dan jenis `kost_dihapus` untuk persetujuan atau `permintaan_hapus_ditolak` untuk penolakan. Pesan penolakan SHALL memuat alasan Admin.

#### Scenario: Persetujuan memberi tahu pemilik

- **WHEN** Admin menyetujui permintaan hapus
- **THEN** pemilik kost menerima notifikasi `kost_dihapus` yang menyebut nama kost

#### Scenario: Penolakan memberi tahu pemilik

- **WHEN** Admin menolak permintaan hapus dengan alasan
- **THEN** pemilik kost menerima notifikasi `permintaan_hapus_ditolak` yang memuat alasan tersebut

#### Scenario: Keputusan tidak dikirim ke Admin lain

- **WHEN** Admin memutuskan permintaan hapus
- **THEN** notifikasi keputusan hanya ditulis bagi pemilik kost, bukan bagi Admin
