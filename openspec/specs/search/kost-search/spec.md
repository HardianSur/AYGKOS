# kost-search Specification

## Purpose

Menyediakan halaman pencarian kost publik yang menyaring katalog berdasarkan lokasi, harga, tipe, ketersediaan, fasilitas, dan aturan, lalu menyajikan hasil sebagai daftar berkartu dan titik pada peta.

## Requirements

### Requirement: Halaman pencarian terbuka tanpa login

Rute `GET /kosts` SHALL merender halaman pencarian bagi pengunjung yang belum masuk maupun pengguna yang sudah masuk pada peran mana pun, tanpa pengalihan dan tanpa galat otorisasi.

#### Scenario: Pengunjung belum masuk membuka halaman pencarian

- **WHEN** pengunjung yang belum masuk membuka `/kosts`
- **THEN** halaman pencarian dirender beserta panel filter, daftar hasil, dan peta

#### Scenario: Pengguna sudah masuk membuka halaman pencarian

- **WHEN** pengguna dengan peran mana pun membuka `/kosts`
- **THEN** halaman pencarian dirender tanpa pengalihan ke dashboard

### Requirement: Pencarian berdasarkan lokasi dalam radius maksimum terpilih

Halaman pencarian SHALL menerima lokasi terpilih berupa koordinat dan radius maksimum pilihan sebesar 1, 2, 3, 5, atau 10 km, dengan radius bawaan 1 km, lalu SHALL hanya menampilkan kost yang jaraknya tidak lebih dari radius tersebut dari koordinat tersebut. Jarak SHALL dihitung tanpa ekstensi basis data spasial.

#### Scenario: Lokasi dipilih tanpa radius

- **WHEN** pengguna memilih salah satu saran lokasi lalu menjalankan pencarian tanpa memilih radius
- **THEN** hasil hanya memuat kost dalam jarak tidak lebih dari 1 km dari koordinat lokasi terpilih dan peta menggambar lingkaran radius 1 km

#### Scenario: Radius pilihan diterapkan

- **WHEN** pengguna memilih radius 5 km lalu menjalankan pencarian
- **THEN** hasil hanya memuat kost dalam jarak tidak lebih dari 5 km dari koordinat lokasi terpilih, peta menggambar lingkaran radius 5 km, dan tautan paginasi mempertahankan pilihan radius

#### Scenario: Hasil di tepi radius

- **WHEN** sebuah kost berjarak tepat sama dengan radius terpilih dari koordinat lokasi terpilih
- **THEN** kost tersebut tetap muncul pada hasil

#### Scenario: Radius di luar pilihan ditolak

- **WHEN** permintaan membawa radius selain 1, 2, 3, 5, atau 10 km
- **THEN** sistem menolak permintaan itu sebagai parameter tidak valid

#### Scenario: Tanpa lokasi

- **WHEN** pengguna menjalankan pencarian tanpa memilih lokasi
- **THEN** hasil tidak disaring berdasarkan jarak dan seluruh kost yang tampil publik ditampilkan menurut urutan yang berlaku

#### Scenario: Koordinat tidak lengkap

- **WHEN** permintaan membawa lintang tanpa bujur atau sebaliknya
- **THEN** sistem menolak permintaan itu sebagai parameter tidak valid dan tidak menjalankan pencarian radius

### Requirement: Filter rentang harga memakai harga mulai

Filter rentang harga SHALL menyaring kost berdasarkan harga tipe kamar aktif termurah milik kost tersebut. Kost SHALL muncul hanya ketika harga mulainya berada di dalam rentang yang dipilih, sehingga angka "harga mulai" pada kartu tidak pernah berada di luar rentang.

#### Scenario: Harga mulai di dalam rentang

- **WHEN** pengguna memfilter rentang 500000 sampai 1000000 dan sebuah kost memiliki tipe aktif berharga 700000 dan 1200000
- **THEN** kost tersebut muncul pada hasil dengan harga mulai 700000

#### Scenario: Harga mulai di luar rentang

- **WHEN** pengguna memfilter rentang 500000 sampai 1000000 dan sebuah kost memiliki tipe aktif berharga 450000 dan 1200000
- **THEN** kost tersebut tidak muncul pada hasil

#### Scenario: Batas rentang kosong

- **WHEN** pengguna hanya mengisi salah satu batas rentang harga
- **THEN** batas yang kosong tidak membatasi hasil sementara batas yang terisi tetap diterapkan

#### Scenario: Rentang terbalik

- **WHEN** permintaan membawa batas bawah lebih besar daripada batas atas
- **THEN** sistem menolak permintaan itu sebagai parameter tidak valid

### Requirement: Filter tipe kost

Halaman pencarian SHALL menyaring kost berdasarkan tipe `putra`, `putri`, atau `campur`, dan SHALL menganggap tidak ada penyaringan tipe ketika pengguna tidak memilih tipe mana pun.

#### Scenario: Tipe dipilih

- **WHEN** pengguna memilih tipe `putri`
- **THEN** hasil hanya memuat kost bertipe `putri`

#### Scenario: Tipe tidak dipilih

- **WHEN** pengguna tidak memilih tipe apa pun
- **THEN** hasil memuat kost dari semua tipe

### Requirement: Filter ketersediaan kamar

Halaman pencarian SHALL menyediakan filter ketersediaan yang menyaring kost berdasarkan keberadaan tipe kamar aktif dengan `available_rooms` lebih dari nol, dan SHALL tetap menampilkan satu kartu per kost.

#### Scenario: Filter ketersediaan aktif

- **WHEN** pengguna mengaktifkan filter ketersediaan kamar
- **THEN** hasil hanya memuat kost yang memiliki minimal satu tipe kamar aktif dengan `available_rooms` lebih dari nol

#### Scenario: Kost tanpa kamar tersedia

- **WHEN** filter ketersediaan aktif dan sebuah kost hanya memiliki tipe kamar aktif dengan `available_rooms` nol
- **THEN** kost tersebut tidak muncul pada hasil

### Requirement: Filter fasilitas dan aturan dibagi empat grup terpisah

Halaman pencarian SHALL menyediakan fasilitas umum, fasilitas kamar, aturan kost, dan aturan kamar sebagai empat grup filter terpisah. Fasilitas umum dan aturan kost SHALL dicocokkan pada tingkat kost; fasilitas kamar dan aturan kamar SHALL dicocokkan pada tingkat tipe kamar aktif, dengan setiap pilihan mendapat tipe kamar aktif tersendiri sehingga pilihan berbeda boleh terpenuhi oleh tipe kamar yang berbeda. Di dalam satu grup, setiap pilihan yang dicentang SHALL terpenuhi seluruhnya, dan grup yang tidak dicentang SHALL tidak membatasi hasil.

#### Scenario: Dua fasilitas umum dipilih

- **WHEN** pengguna mencentang dua fasilitas umum pada grup fasilitas umum
- **THEN** hasil hanya memuat kost yang memiliki kedua fasilitas umum tersebut

#### Scenario: Fasilitas kamar dicocokkan pada tipe kamar aktif

- **WHEN** pengguna mencentang sebuah fasilitas kamar
- **THEN** hasil hanya memuat kost yang memiliki minimal satu tipe kamar aktif dengan fasilitas kamar tersebut

#### Scenario: Aturan kost dicocokkan pada tingkat kost

- **WHEN** pengguna mencentang sebuah aturan kost
- **THEN** hasil hanya memuat kost yang memiliki aturan kost tersebut

#### Scenario: Aturan kamar dicocokkan pada tipe kamar aktif

- **WHEN** pengguna mencentang sebuah aturan kamar
- **THEN** hasil hanya memuat kost yang memiliki minimal satu tipe kamar aktif dengan aturan kamar tersebut

#### Scenario: Grup berbeda digabung dengan AND

- **WHEN** pengguna mencentang satu fasilitas umum dan satu aturan kost
- **THEN** hasil hanya memuat kost yang memiliki keduanya

#### Scenario: Grup kosong tidak menyaring

- **WHEN** pengguna tidak mencentang satu pun pilihan pada suatu grup
- **THEN** grup tersebut tidak membatasi hasil

### Requirement: Pengurutan hasil pencarian

Halaman pencarian SHALL mendukung urutan terdekat, termurah, termahal, dan terbaru. Tanpa pilihan pengguna, urutan default SHALL terbaru, atau terdekat ketika lokasi dipilih. Urutan terdekat SHALL hanya tersedia ketika lokasi dipilih.

#### Scenario: Urutan default tanpa lokasi

- **WHEN** pengguna menjalankan pencarian tanpa lokasi dan tanpa memilih urutan
- **THEN** hasil diurutkan dari `created_at` terbaru

#### Scenario: Urutan default dengan lokasi

- **WHEN** pengguna menjalankan pencarian dengan lokasi dan tanpa memilih urutan
- **THEN** hasil diurutkan menaik berdasarkan jarak terhitung

#### Scenario: Urutan termurah dan termahal

- **WHEN** pengguna memilih urutan termurah atau termahal
- **THEN** hasil diurutkan berdasarkan harga mulai kost secara menaik atau menurun

#### Scenario: Urutan terdekat tanpa lokasi

- **WHEN** pengguna memilih urutan terdekat tanpa menentukan lokasi
- **THEN** pilihan tersebut tidak diterapkan dan hasil memakai urutan terbaru

#### Scenario: Nilai urutan tidak dikenal

- **WHEN** permintaan membawa nilai urutan di luar empat nilai yang didukung
- **THEN** sistem menolak permintaan itu sebagai parameter tidak valid

### Requirement: Hasil pencarian dipagination sebagai kartu

Halaman pencarian SHALL menampilkan hasil dalam bentuk kartu, dua belas kartu per halaman, dengan navigasi halaman yang mempertahankan seluruh parameter filter. Setiap kartu SHALL memuat foto utama, nama, kota, tipe kost, harga mulai dari tipe kamar aktif termurah, jumlah kamar tersedia sebagai penjumlahan `available_rooms` tipe kamar aktif, dan tautan ke halaman detail kost.

#### Scenario: Hasil melebihi satu halaman

- **WHEN** pencarian menghasilkan lebih dari dua belas kost
- **THEN** halaman pertama menampilkan dua belas kartu dan navigasi halaman membawa ke kartu berikutnya

#### Scenario: Filter bertahan saat berpindah halaman

- **WHEN** pengguna berpindah ke halaman berikutnya
- **THEN** seluruh filter dan urutan yang aktif tetap terpakai pada halaman tersebut

#### Scenario: Hasil kosong

- **WHEN** tidak ada kost yang memenuhi filter maupun radius
- **THEN** halaman menampilkan pesan bahwa hasil kosong beserta saran memperluas kriteria, tanpa kartu palsu

### Requirement: Peta menampilkan seluruh hasil filter

Peta hasil pencarian SHALL menampilkan titik untuk seluruh kost hasil filter, bukan hanya halaman aktif, dengan batas atas 200 titik. Ketika hasil melebihi batas itu, peta SHALL menampilkan 200 titik pertama menurut urutan yang berlaku dan SHALL memberi tahu pengguna bahwa titik yang ditampilkan dibatasi.

#### Scenario: Hasil kurang dari batas

- **WHEN** pencarian menghasilkan 30 kost
- **THEN** peta menampilkan 30 titik meskipun daftar kartu dipagination

#### Scenario: Hasil melebihi batas marker

- **WHEN** pencarian menghasilkan lebih dari 200 kost
- **THEN** peta menampilkan 200 titik pertama dan menampilkan keterangan bahwa jumlah titik dibatasi

#### Scenario: Marker dipilih

- **WHEN** pengguna memilih salah satu titik pada peta
- **THEN** sistem menampilkan ringkasan kost berupa nama dan harga mulai beserta tautan ke halaman detail

### Requirement: Filter tersimpan pada alamat halaman

Halaman pencarian SHALL membaca seluruh filter dan urutan dari query string, sehingga keadaan pencarian dapat dibagikan lewat tautan dan bertahan saat halaman dimuat ulang.

#### Scenario: Tautan pencarian dibagikan

- **WHEN** pengguna membuka tautan `/kosts` yang membawa parameter lokasi, harga, dan fasilitas
- **THEN** panel filter dan hasil ditampilkan sesuai parameter tersebut

#### Scenario: Halaman dimuat ulang

- **WHEN** pengguna memuat ulang halaman hasil pencarian
- **THEN** filter dan urutan yang sedang aktif tetap terpakai

### Requirement: Hanya kost tampil publik yang masuk hasil pencarian

Hasil pencarian SHALL hanya memuat kost yang berstatus `disetujui`, belum dihapus secara lunak, dimiliki akun aktif, dan memiliki minimal satu tipe kamar berstatus `aktif` dengan `available_rooms` lebih dari nol. Tipe kamar `nonaktif` SHALL NOT dihitung pada harga mulai, jumlah kamar tersedia, filter fasilitas kamar, maupun filter aturan kamar.

#### Scenario: Kost belum disetujui tidak tampil

- **WHEN** pencarian dijalankan dan terdapat kost berstatus `menunggu_verifikasi`
- **THEN** kost tersebut tidak muncul pada hasil maupun peta

#### Scenario: Kost milik akun nonaktif tidak tampil

- **WHEN** pemilik sebuah kost dinonaktifkan Admin
- **THEN** kost miliknya tidak muncul pada hasil meskipun statusnya `disetujui`

#### Scenario: Kost tanpa kamar tersedia tidak tampil

- **WHEN** sebuah kost hanya memiliki tipe kamar aktif dengan `available_rooms` nol dan filter ketersediaan tidak diaktifkan
- **THEN** kost tersebut tetap tidak muncul karena hasil pencarian hanya memuat kost dengan kamar tersedia

#### Scenario: Tipe kamar nonaktif diabaikan

- **WHEN** sebuah kost memiliki tipe aktif berharga 800000 dengan dua kamar tersedia dan tipe nonaktif berharga 600000 dengan lima kamar tersedia
- **THEN** kartu menampilkan harga mulai 800000 dan dua kamar tersedia

### Requirement: Filter kota exact match

Halaman pencarian SHALL menerima parameter `kota` dan hanya menampilkan kost yang nilai `kosts.city`-nya sama persis dengan nilai tersebut. Filter kota SHALL digabung dengan filter lain yang aktif, dan pilihan kota SHALL tetap terpakai pada tautan paginasi serta bertahan saat pengguna mengubah filter lain.

#### Scenario: Kota menyaring hasil

- **WHEN** pengguna membuka `/kosts?kota=Bandung` dan ada kost ber-kota `Bandung` serta `Kabupaten Bandung`
- **THEN** hasil hanya memuat kost dengan nilai kota `Bandung`

#### Scenario: Kota tetap terpakai saat filter lain berubah

- **WHEN** pengguna membuka hasil ber-filter `kota=Bandung`, lalu menyalakan filter ketersediaan
- **THEN** hasil tetap dibatasi ke kota `Bandung` dan parameter `kota` masih ada pada tautan halaman

#### Scenario: Kota tanpa hasil

- **WHEN** pengguna membuka filter kota yang tidak cocok dengan kost publik mana pun
- **THEN** halaman menampilkan keadaan kosong tanpa galat

#### Scenario: Nilai kota kosong

- **WHEN** permintaan membawa `kota` berisi string kosong
- **THEN** filter kota diabaikan dan hasil tidak dibatasi kota
