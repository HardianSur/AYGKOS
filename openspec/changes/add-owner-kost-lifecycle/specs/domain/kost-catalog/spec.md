# Spec Delta

## ADDED Requirements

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

## MODIFIED Requirements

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
