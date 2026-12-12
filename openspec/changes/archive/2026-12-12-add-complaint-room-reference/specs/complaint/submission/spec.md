# Spec Delta

## MODIFIED Requirements

### Requirement: Kost terkait wajib hanya untuk kategori laporan_kost

Sistem SHALL mewajibkan `kost_id` ketika kategori `laporan_kost`, dan SHALL mengabaikan `kost_id` menjadi kosong untuk kategori lain. Kost yang dipilih SHALL berasal dari katalog publik, yaitu kost disetujui, aktif, dan milik Pemilik Kost aktif. Bila kategori `laporan_kost` juga menyertakan `room_type_id`, tipe kamar tersebut SHALL milik kost yang dipilih.

#### Scenario: Laporan kost tanpa kost ditolak

- **WHEN** formulir berkategori `laporan_kost` dikirim tanpa memilih kost
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom kost

#### Scenario: Kost di luar katalog publik ditolak

- **WHEN** formulir berkategori `laporan_kost` mengirim kost yang belum disetujui atau nonaktif
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom kost

#### Scenario: Kategori lain tidak merujuk kost

- **WHEN** formulir berkategori `kendala_sistem` dikirim dengan `kost_id`
- **THEN** aduan tersimpan dengan `kost_id` kosong

### Requirement: Detail aduan menampilkan isi, lampiran, status, dan tanggapan

Halaman detail aduan milik pengguna SHALL menampilkan kategori, judul, deskripsi, kost terkait bila ada, tipe kamar terkait bila ada, status terbaru, tanggal pengajuan, lampiran melalui tautan bertanda tangan, serta tanggapan Admin beserta waktunya bila sudah ada.

#### Scenario: Detail memuat tanggapan Admin

- **WHEN** pengguna membuka detail aduan yang sudah ditanggapi
- **THEN** halaman menampilkan teks tanggapan dan waktu tanggapan

#### Scenario: Detail tanpa tanggapan

- **WHEN** pengguna membuka detail aduan berstatus `baru`
- **THEN** halaman menampilkan status `Baru` tanpa teks tanggapan

#### Scenario: Detail memuat lampiran bertanda tangan

- **WHEN** pengguna membuka detail aduan yang memiliki dua lampiran
- **THEN** kedua lampiran tersedia lewat tautan bertanda tangan

## ADDED Requirements

### Requirement: Aduan boleh merujuk satu tipe kamar

Aduan berkategori `laporan_kost` SHALL menerima `room_type_id` opsional yang merujuk baris `room_types` pada kost terpilih. `room_type_id` SHALL NOT disimpan untuk kategori selain `laporan_kost`, dan saat kost atau tipe kamar terkait dihapus, rujukan pada aduan SHALL menjadi kosong tanpa menghapus aduan.

#### Scenario: Aduan ber-room menyimpan tipe kamar

- **WHEN** formulir berkategori `laporan_kost` dikirim dengan kost dan tipe kamar milik kost itu
- **THEN** aduan tersimpan dengan `kost_id` dan `room_type_id` terisi

#### Scenario: Tipe kamar bukan milik kost ditolak

- **WHEN** formulir berkategori `laporan_kost` mengirim `room_type_id` milik kost lain
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom tipe kamar

#### Scenario: Kategori lain mengabaikan tipe kamar

- **WHEN** formulir berkategori `kendala_sistem` dikirim dengan `room_type_id`
- **THEN** aduan tersimpan dengan `room_type_id` kosong

#### Scenario: Tipe kamar dihapus tidak menghapus aduan

- **WHEN** tipe kamar yang dirujuk sebuah aduan dihapus
- **THEN** aduan tetap ada dan `room_type_id`-nya kosong

### Requirement: Pengajuan aduan dari halaman detail tipe kamar

Halaman detail tipe kamar SHALL menampilkan tombol **Laporkan** bagi pengguna yang berhak mengajukan aduan. Tombol SHALL membuka formulir aduan dengan kost dan tipe kamar terisi dan terkunci, kategori `laporan_kost` terpilih. Guest yang menekan tombol SHALL diarahkan ke halaman masuk lalu kembali ke detail tipe kamar.

#### Scenario: Customer menekan Laporkan

- **WHEN** Customer terverifikasi menekan tombol Laporkan pada detail tipe kamar
- **THEN** formulir aduan terbuka dengan kost dan tipe kamar terkunci serta kategori `laporan_kost` terpilih

#### Scenario: Guest menekan Laporkan

- **WHEN** Guest menekan tombol Laporkan pada detail tipe kamar
- **THEN** Guest diarahkan ke halaman masuk lalu kembali ke detail tipe kamar

#### Scenario: Jalur umum tetap tersedia

- **WHEN** pengguna membuka `/complaints/create` tanpa konteks tipe kamar
- **THEN** formulir tetap menyediakan pilihan kost untuk kategori `laporan_kost`

### Requirement: Daftar aduan Admin menampilkan tipe kamar terkait

Daftar dan detail aduan pada antrean Admin SHALL menampilkan tipe kamar terkait bila aduan merujuknya, di samping kost terkait yang sudah ada.

#### Scenario: Admin melihat aduan ber-room

- **WHEN** Admin membuka aduan yang merujuk tipe kamar
- **THEN** halaman menampilkan nama kost dan nama tipe kamar terkait