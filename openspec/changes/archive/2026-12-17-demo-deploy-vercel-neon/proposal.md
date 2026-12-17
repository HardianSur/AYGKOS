# Proposal

## Why

Demo aplikasi perlu dapat diakses publik melalui Vercel dengan basis data Neon PostgreSQL, tanpa mengubah pengalaman pengembangan lokal yang memakai disk lokal. Filesystem Vercel bersifat sementara dan body request dibatasi 4.5 MB, sedangkan alur unggah foto, dokumen verifikasi, dan lampiran aduan harus tetap berfungsi pada demo. Pembersihan berkas terjadwal tidak dibutuhkan untuk demo, sehingga cron dan queue worker dapat dinonaktifkan sementara.

## What Changes

- Memilih backend disk `local` dan `public` berdasarkan environment: lokal tetap memakai filesystem lokal, demo Vercel memakai Neon Object Storage yang kompatibel S3 tanpa mengubah nama disk atau path di basis data.
- Menyesuaikan pembentukan URL berkas privat agar memakai tautan bertanda tangan lokal pada mode lokal dan temporary URL object storage pada mode S3.
- Menambahkan konfigurasi deployment Vercel berbasis container Docker + FrankenPHP, konfigurasi Neon PostgreSQL (koneksi pooled untuk aplikasi dan direct untuk migrasi), serta dokumentasi variabel lingkungan dan langkah seeding demo ke Neon.
- Menetapkan batasan demo Vercel: unggahan melalui body request dengan total maksimal 4.5 MB per request; unggahan massal didemokan di lokal. Cron dan queue worker pembersihan berkas tidak dijalankan di Vercel demo, tetapi kode, migrasi, dan penghapusan berkas langsung tetap dipertahankan.
- Menambahkan pengujian untuk pemilihan disk dan pembentukan URL privat pada kedua mode penyimpanan.

## Capabilities

### New Capabilities

- `platform/demo-deployment`: deployment demo Vercel + Neon, batasan body request, penonaktifan cron/queue demo, dan alur seeding ke lingkungan demo.

### Modified Capabilities

- `platform/file-storage`: backend penyimpanan dapat dipilih lewat environment dengan nama disk tetap, serta penyajian berkas privat menyesuaikan driver penyimpanan.

## Impact

- Kode: `config/filesystems.php`, `app/Support/PrivateFileUrl.php`, konfigurasi deployment Vercel, dokumentasi deployment, dan tes terkait.
- Dependensi: menambahkan adapter S3 Laravel (`league/flysystem-aws-s3-v3`) untuk disk S3-compatible.
- Sistem: Vercel Functions/Container, Neon PostgreSQL, Neon Object Storage; lokal tetap memakai disk lokal.
- Tidak mengubah `docs/ERD/erd.md` maupun `docs/FunctionalRequirment/functional_requirment.md`.
