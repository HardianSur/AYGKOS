# Spec Delta

## MODIFIED Requirements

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

## ADDED Requirements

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
