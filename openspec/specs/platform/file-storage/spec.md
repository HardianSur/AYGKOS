# file-storage Specification

## Purpose

Menetapkan cara berkas unggahan disimpan dan disajikan, sehingga foto kost dapat diakses publik sementara dokumen identitas dan lampiran aduan tetap privat tanpa bergantung pada penyedia penyimpanan tertentu.

## Requirements

### Requirement: Pemisahan berkas publik dan privat

Sistem SHALL menyimpan foto kost dan foto profil pengguna pada penyimpanan publik, dan SHALL menyimpan dokumen verifikasi kost serta lampiran aduan pada penyimpanan privat yang tidak dapat diakses langsung melalui URL publik.

#### Scenario: Foto kost diakses publik

- **WHEN** pengguna membuka halaman detail kost yang telah disetujui
- **THEN** foto kost tampil melalui URL publik yang dapat diakses tanpa autentikasi

#### Scenario: Foto profil diakses publik

- **WHEN** foto profil seorang pengguna ditampilkan pada header aplikasi
- **THEN** foto dimuat melalui URL publik tanpa memerlukan autentikasi tambahan

#### Scenario: Dokumen verifikasi diakses langsung

- **WHEN** pengguna tanpa peran Admin mencoba membuka URL langsung berkas dokumen verifikasi kost
- **THEN** permintaan ditolak dan isi berkas tidak dikirimkan

#### Scenario: Admin membuka dokumen verifikasi

- **WHEN** Admin membuka detail kost berstatus Menunggu Verifikasi
- **THEN** sistem menyajikan dokumen verifikasi melalui tautan sementara yang berlaku terbatas waktu

#### Scenario: Lampiran aduan hanya untuk pihak berwenang

- **WHEN** pengguna selain pemilik aduan dan Admin meminta lampiran aduan
- **THEN** permintaan ditolak

### Requirement: Batas tipe dan ukuran berkas

Sistem SHALL menolak unggahan yang tipenya tidak termasuk jenis berkas yang diizinkan atau yang ukurannya melebihi batas per jenis berkas, dan SHALL menampilkan pesan kesalahan pada kolom unggahan tanpa menyimpan berkas tersebut.

#### Scenario: Foto kost melebihi batas ukuran

- **WHEN** Pemilik Kost mengunggah foto kost berukuran lebih besar dari 3 MB
- **THEN** unggahan ditolak dengan pesan kesalahan dan tidak ada berkas tersimpan

#### Scenario: Dokumen verifikasi bertipe tidak diizinkan

- **WHEN** Pemilik Kost mengunggah dokumen verifikasi dengan tipe berkas di luar daftar yang diizinkan (gambar atau PDF)
- **THEN** unggahan ditolak dengan pesan kesalahan

#### Scenario: Lampiran aduan melebihi jumlah maksimum

- **WHEN** pengguna melampirkan lebih dari 3 berkas pada satu aduan
- **THEN** sistem menolak berkas berlebih dan meminta pengguna mengurangi jumlah lampiran

#### Scenario: Unggahan sah diterima

- **WHEN** pengguna mengunggah berkas dengan tipe yang diizinkan dan ukuran di bawah batas
- **THEN** berkas tersimpan pada penyimpanan yang sesuai dan path-nya tercatat pada basis data

### Requirement: Penyimpanan path, bukan URL

Sistem SHALL menyimpan lokasi berkas sebagai path atau key pada kolom basis data, dan SHALL membentuk URL sajian saat runtime sehingga penggantian penyedia penyimpanan tidak memerlukan perubahan data.

#### Scenario: Berkas lama tetap dapat disajikan

- **WHEN** konfigurasi penyimpanan diubah ke penyedia lain yang memuat berkas dengan path yang sama
- **THEN** berkas lama tetap dapat disajikan tanpa memperbarui kolom path pada basis data

#### Scenario: Berkas hilang dari penyimpanan

- **WHEN** permintaan penyajian berkas menunjuk path yang tidak ada pada penyimpanan
- **THEN** sistem menampilkan tanggapan tidak ditemukan dan tidak menampilkan galat internal

### Requirement: Pembersihan berkas saat data dihapus

Sistem SHALL menghapus berkas terkait ketika entitas pemiliknya dihapus, sehingga tidak meninggalkan berkas yatim pada penyimpanan.

#### Scenario: Kost dihapus

- **WHEN** Pemilik Kost menghapus kost miliknya
- **THEN** foto kost dan dokumen verifikasinya turut terhapus dari penyimpanan

#### Scenario: Penggantian foto kost

- **WHEN** Pemilik Kost mengganti foto utama kost
- **THEN** berkas foto lama terhapus dari penyimpanan setelah penyimpanan berkas baru berhasil

#### Scenario: Akun dihapus

- **WHEN** sebuah akun dihapus
- **THEN** berkas foto profil akun tersebut turut terhapus dari penyimpanan

#### Scenario: Penggantian foto profil

- **WHEN** pengguna mengganti foto profilnya
- **THEN** berkas foto lama terhapus dari penyimpanan setelah penyimpanan berkas baru berhasil, dan tetap tersimpan bila penyimpanan berkas baru gagal

### Requirement: Foto kost dikonversi ke WebP sebelum disimpan

Sistem SHALL mengonversi setiap foto kost yang lolos validasi menjadi WebP dengan sisi terpanjang maksimal 1600 piksel, tanpa memperbesar gambar yang lebih kecil, dan tanpa memotong rasionya. Berkas asli SHALL NOT disimpan. Nilai yang dicatat pada basis data SHALL berupa path pada penyimpanan publik, bukan URL.

#### Scenario: Foto berukuran besar dikonversi

- **WHEN** Pemilik Kost mengunggah foto kost berukuran 4000×3000 piksel
- **THEN** berkas yang tersimpan berformat WebP dengan sisi terpanjang 1600 piksel dan rasionya tetap

#### Scenario: Foto kecil tidak diperbesar

- **WHEN** Pemilik Kost mengunggah foto kost berukuran 800×600 piksel
- **THEN** berkas yang tersimpan berformat WebP dengan ukuran tidak melebihi 800×600 piksel

#### Scenario: Orientasi foto dihormati

- **WHEN** Pemilik Kost mengunggah foto kost yang memuat metadata orientasi kamera
- **THEN** foto tersimpan dengan orientasi tegak sesuai metadata tersebut

#### Scenario: Berkas asli tidak tersimpan

- **WHEN** foto kost berhasil disimpan
- **THEN** hanya berkas WebP hasil konversi yang ada pada penyimpanan, dan kolom basis data memuat path berkas tersebut

### Requirement: Foto profil dan foto kost memakai satu jalur konversi gambar

Konversi gambar untuk foto profil dan foto kost SHALL memakai mekanisme yang sama, dengan perbedaan hanya pada bentuk akhir: foto profil dipotong persegi dan diperkecil ke 400×400, sedangkan foto kost diperkecil proporsional dengan batas 1600 piksel.

#### Scenario: Perilaku foto profil tidak berubah

- **WHEN** pengguna mengganti foto profil
- **THEN** berkas yang tersimpan tetap berformat WebP berukuran 400×400 dan path lama terhapus setelah berkas baru berhasil

#### Scenario: Konversi gagal

- **WHEN** penyimpanan gambar hasil konversi gagal
- **THEN** galat dilaporkan ke pengguna dan tidak ada path yang tercatat pada basis data

### Requirement: Backend penyimpanan mengikuti lingkungan

Sistem SHALL mempertahankan disk privat `local` dan disk publik `public`, dengan filesystem lokal sebagai default pengembangan dan object storage S3-compatible pada demo Vercel melalui konfigurasi lingkungan. Mengganti backend SHALL NOT mengubah path berkas yang tersimpan di basis data.

#### Scenario: Pengembangan lokal memakai filesystem lokal

- **WHEN** aplikasi dijalankan secara lokal tanpa konfigurasi object storage
- **THEN** foto kost dan foto profil tersimpan di bawah penyimpanan publik lokal, sedangkan dokumen verifikasi dan lampiran aduan tersimpan di bawah penyimpanan privat lokal

#### Scenario: Demo Vercel memakai object storage

- **WHEN** aplikasi dijalankan dengan konfigurasi object storage S3-compatible
- **THEN** berkas publik dan berkas privat baru disimpan pada bucket object storage sesuai visibilitasnya

#### Scenario: Path tetap sama antar-backend

- **WHEN** berkas dengan path yang sama tersedia pada penyimpanan lokal lalu diakses melalui object storage
- **THEN** baris basis data tetap memakai path tersebut tanpa migrasi data dan berkas dapat disajikan

### Requirement: URL berkas privat mengikuti backend penyimpanan

Tautan berkas privat SHALL berupa URL sementara bertanda tangan berumur 10 menit yang dibentuk saat runtime. Pada backend lokal URL SHALL memakai penyajian bertanda tangan aplikasi, sedangkan pada object storage URL SHALL memakai temporary URL object storage. Akses tanpa tanda tangan sah atau setelah kedaluwarsa SHALL ditolak.

#### Scenario: Tautan privat pada backend lokal

- **WHEN** aplikasi membentuk tautan dokumen verifikasi atau lampiran aduan pada backend lokal
- **THEN** URL yang dihasilkan bertanda tangan, menunjuk penyajian berkas aplikasi, dan dapat dibuka selama masa berlaku

#### Scenario: Tautan privat pada object storage

- **WHEN** aplikasi membentuk tautan dokumen verifikasi atau lampiran aduan pada backend object storage
- **THEN** URL yang dihasilkan merupakan temporary URL object storage yang bertanda tangan dan dapat dibuka selama masa berlaku

#### Scenario: Tautan privat tidak sah

- **WHEN** pengguna membuka tautan berkas privat tanpa tanda tangan sah atau setelah masa berlakunya habis
- **THEN** permintaan ditolak dan isi berkas tidak dikirimkan

#### Scenario: Berkas privat hilang

- **WHEN** tautan sah menunjuk path yang tidak ada pada backend aktif
- **THEN** sistem menampilkan tanggapan tidak ditemukan tanpa galat internal

### Requirement: URL berkas publik mengikuti backend penyimpanan

URL foto kost dan foto profil SHALL dibentuk dari disk publik aktif sehingga mengarah ke filesystem lokal pada pengembangan dan ke URL publik bucket object storage pada demo Vercel, tanpa menyimpan URL tersebut di basis data.

#### Scenario: URL publik lokal

- **WHEN** foto kost ditampilkan pada pengembangan lokal
- **THEN** URL mengarah ke berkas pada penyimpanan publik lokal dan dapat diakses tanpa autentikasi

#### Scenario: URL publik object storage

- **WHEN** foto kost ditampilkan pada demo Vercel dengan object storage
- **THEN** URL mengarah ke bucket publik object storage dan dapat diakses tanpa autentikasi
