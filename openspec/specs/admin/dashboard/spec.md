# admin/dashboard Specification

## Purpose

Menyediakan dashboard Admin yang memantau antrean verifikasi kost dan penanganan aduan dalam bentuk angka ringkas dan chart yang dapat ditelusuri, sesuai `FR-DSH-02` yang diperluas.

## Requirements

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

### Requirement: Dashboard menampilkan jumlah kamar tersedia

Dashboard SHALL menampilkan jumlah kamar tersedia sebagai penjumlahan `available_rooms` seluruh tipe kamar berstatus `aktif` pada kost yang belum dihapus, tanpa memandang status verifikasi maupun status aktif pemiliknya. Angka ini SHALL menggambarkan keadaan saat halaman dimuat dan SHALL NOT berubah karena penyaring periode.

#### Scenario: Hanya tipe kamar aktif dijumlahkan

- **WHEN** sebuah kost memiliki tipe kamar aktif dengan 4 kamar tersedia dan tipe kamar nonaktif dengan 6 kamar tersedia
- **THEN** angka kamar tersedia bertambah 4, bukan 10

#### Scenario: Kost terhapus tidak dihitung

- **WHEN** sebuah kost yang memiliki tipe kamar aktif dihapus
- **THEN** tipe kamar kost itu tidak lagi menambah angka kamar tersedia

#### Scenario: Angka tetap saat chart disaring

- **WHEN** Admin menerapkan rentang periode satu bulan lalu pada salah satu chart
- **THEN** angka kamar tersedia tidak berubah dan ditampilkan sebagai keadaan saat ini

### Requirement: Dashboard menampilkan jumlah pengguna per peran

Dashboard SHALL menampilkan jumlah akun untuk setiap peran yang ada pada tabel `roles`, termasuk peran yang belum memiliki akun dengan angka nol. Peran yang ditambahkan kemudian SHALL ikut tampil tanpa perubahan halaman maupun kode penyajian.

#### Scenario: Setiap peran tampil

- **WHEN** terdapat tiga akun `customer`, dua akun `pemilik_kost`, dan satu akun `admin`
- **THEN** chart pengguna menampilkan angka tiga, dua, dan satu

#### Scenario: Peran tanpa akun tampil nol

- **WHEN** peran `super_admin` ada tetapi belum memiliki akun
- **THEN** peran itu tampil dengan angka nol, bukan hilang

#### Scenario: Filter periode pengguna membatasi kohort pengguna

- **WHEN** Admin menerapkan rentang periode pada chart pengguna dan dua akun dibuat di luar rentang tersebut
- **THEN** kedua akun itu tidak ikut dihitung pada chart pengguna

### Requirement: Setiap chart dashboard Admin punya periode sendiri

Setiap chart SHALL memiliki penyaring `{prefix}_dari` dan `{prefix}_sampai` berformat `YYYY-MM-DD`, dengan prefix `kost` untuk chart kost, `aduan` untuk chart aduan per status, `kategori` untuk chart aduan per kategori, dan `pengguna` untuk chart pengguna per peran. Bila salah satu batas valid, hanya chart tersebut yang SHALL dihitung dari baris yang `created_at`-nya berada di dalam rentang inklusif itu, dikelompokkan menurut nilai kolomnya saat ini. Chart lain SHALL tetap dihitung dari seluruh data, dan dashboard SHALL NOT memiliki penyaring periode global. Nilai yang tidak valid atau rentang terbalik SHALL diabaikan pada chart bersangkutan tanpa menampilkan galat, dan chart tanpa parameter SHALL menghitung seluruh data.

Penyaring SHALL berupa satu tombol di kanan atas kepala kartu chart yang menampilkan rentang aktif atau "Semua". Membukanya SHALL menampilkan daftar rentang cepat dan kalender untuk rentang khusus. Terapkan SHALL menulis query hanya untuk chart itu, Batal SHALL menutup panel tanpa mengubah query, dan pilihan "Semua" SHALL menghapus kedua parameter chart itu. Di layar sempit panel SHALL tampil sebagai dialog yang seluruh isinya berada di dalam viewport.

#### Scenario: Kost dihitung menurut tanggal pengajuan

- **WHEN** Admin menerapkan rentang 1–30 November pada chart kost dan sebuah kost diajukan 5 November
- **THEN** kost itu ikut dihitung pada kelompok statusnya saat ini

#### Scenario: Kost di luar rentang tidak dihitung

- **WHEN** Admin menerapkan rentang 1–30 November pada chart kost dan sebuah kost diajukan 2 Desember
- **THEN** kost itu tidak ikut dihitung pada kelompok mana pun

#### Scenario: Chart lain tidak terpengaruh

- **WHEN** Admin menerapkan rentang pada chart kost
- **THEN** chart aduan, chart kategori, dan chart pengguna tetap dihitung dari seluruh data

#### Scenario: Chart aduan per status dan per kategori berdiri sendiri

- **WHEN** Admin menerapkan rentang berbeda pada chart aduan per status dan chart aduan per kategori
- **THEN** masing-masing chart hanya memakai rentangnya sendiri

#### Scenario: Tanggal tidak valid diabaikan

- **WHEN** Admin mengirim `kost_dari=2026-13-45`
- **THEN** dashboard tampil tanpa galat dan chart kost menghitung seluruh data

#### Scenario: Rentang terbalik diabaikan

- **WHEN** Admin mengirim `kost_dari` lebih akhir daripada `kost_sampai`
- **THEN** kedua nilai diabaikan pada chart kost, sedangkan chart lain tetap memakai rentangnya

#### Scenario: Rentang kost berlaku pada KPI

- **WHEN** Admin menerapkan rentang pada chart kost yang tidak memuat kost menunggu verifikasi mana pun
- **THEN** KPI kost menunggu verifikasi menampilkan nol

#### Scenario: Rentang aduan berlaku pada KPI

- **WHEN** Admin menerapkan rentang pada chart aduan per status yang tidak memuat aduan baru mana pun
- **THEN** KPI aduan baru menampilkan nol

#### Scenario: Rentang cepat mengisi panel

- **WHEN** Admin membuka penyaring chart kost lalu memilih "Bulan lalu"
- **THEN** panel menampilkan rentang bulan lalu dan Terapkan menulis `kost_dari` serta `kost_sampai` tanpa mengubah chart lain

#### Scenario: Batal tidak mengubah rentang

- **WHEN** Admin membuka penyaring, memilih rentang lain, lalu menekan Batal
- **THEN** panel tertutup dan query chart itu tetap seperti sebelumnya

#### Scenario: Semua menghapus rentang

- **WHEN** Admin membuka penyaring chart yang sudah punya rentang lalu memilih "Semua" dan Terapkan
- **THEN** `{prefix}_dari` dan `{prefix}_sampai` chart itu dihapus dan chart menghitung seluruh data

#### Scenario: Panel ponsel tetap di dalam viewport

- **WHEN** Admin membuka penyaring pada ponsel
- **THEN** panel tampil sebagai dialog dari bawah, tidak terpotong, dan seluruh kontrolnya dapat dicapai tanpa gulir horizontal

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
