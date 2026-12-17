# Spec Delta

## ADDED Requirements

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
