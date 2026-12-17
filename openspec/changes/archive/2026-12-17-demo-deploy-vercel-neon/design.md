# Design

## Context

Lihat `proposal.md` untuk motivasi. Kondisi saat ini yang membentuk desain:

- `config/filesystems.php` mendefinisikan disk `local` (privat, `storage/app/private`) dan `public` (publik, `storage/app/public`); keduanya memakai driver `local`.
- `app/Support/PrivateFileUrl.php` selalu membentuk route `storage.local` bertanda tangan relatif, karena adapter lokal tidak mendukung `Storage::temporaryUrl()`.
- `StoreImage`, `SubmitKost`, `UpdateKost`, `DeleteKost`, dan `DemoDataSeeder` memakai nama disk `local`/`public` secara langsung.
- `routes/console.php` menjadwalkan `kost:process-file-cleanups` setiap menit; job `ProcessKostFileCleanup` memakai queue `database`. Hanya job ini yang queued.
- Vercel menjalankan container/function dengan filesystem sementara dan batas body total 4.5 MB per request.
- Neon menyediakan PostgreSQL 16 dengan endpoint pooled untuk lalu lintas aplikasi dan endpoint direct untuk migrasi.
- Pengembangan lokal tetap memakai lerd/disk lokal; demo Vercel memakai Neon Object Storage yang kompatibel S3.

## Goals / Non-Goals

**Goals:**

- Nama disk `local` dan `public` serta path di basis data tetap sama di lokal dan Vercel.
- Backend penyimpanan dipilih lewat environment tanpa cabang kode di Action/Model.
- URL publik dan URL privat bekerja pada driver lokal maupun object storage.
- Deployment Vercel dapat diulang: build aset, migrasi, seeding, dan konfigurasi Neon terdokumentasi.
- Demo Vercel berjalan tanpa cron/queue worker; lokal tetap dapat memakai queue dan unggahan penuh.

**Non-Goals:**

- Direct upload dari browser ke object storage. Unggahan tetap melalui body request aplikasi.
- Dukungan penuh untuk produksi: worker permanen, retry cleanup, CDN, dan hardening operasional di luar demo.
- Perubahan logika bisnis, ERD, atau batas unggah di `config/uploads.php`.
- Dukungan penyedia object storage selain yang kompatibel S3.

## Decisions

### 1. Backend disk dipilih lewat environment, nama disk tetap

Tambahkan `FILESYSTEM_BACKEND=local|s3` dengan default `local`. `config/filesystems.php` membangun disk `local` dan `public` sesuai nilai tersebut:

- `local`: perilaku sekarang, filesystem lokal.
- `s3`: kedua disk memakai driver `s3`; `local` memakai bucket privat, `public` memakai bucket publik. Kredensial, region, endpoint, dan path-style dibaca dari variabel `AWS_*`. Bucket publik memakai `AWS_PUBLIC_BUCKET` dan URL publik opsional `AWS_PUBLIC_URL`.

Tambahkan dependensi `league/flysystem-aws-s3-v3`. Tidak ada perubahan pada pemanggilan `Storage::disk('local')` atau `Storage::disk('public')`.

Alternatif yang ditolak: mengganti `FILESYSTEM_DISK` lalu menulis ulang seluruh call site; lebih besar diff dan mudah meninggalkan satu disk yang salah. Membuat disk baru bernama `s3-private`/`s3-public` juga menambah cabang di banyak Action.

Bucket publik diberi kebijakan baca publik di sisi bucket. Jangan bergantung pada ACL per objek karena penyedia S3-compatible tertentu menonaktifkan ACL.

### 2. URL privat memilih mekanisme sesuai kemampuan driver

`PrivateFileUrl::for($path)` mengambil `Storage::disk('local')`. Jika `providesTemporaryUrls()` bernilai benar, hasilnya `temporaryUrl($path, now()->addMinutes(10))`; jika tidak, tetap memakai route `storage.local` bertanda tangan relatif seperti sekarang. Masa berlaku tetap 10 menit.

Alternatif yang ditolak: selalu memproksi berkas S3 melalui route aplikasi. Itu menambah beban PHP dan egress, serta tidak diperlukan untuk demo.

URL publik tidak berubah: seluruh pemanggil sudah memakai `Storage::disk('public')->url($path)`, sehingga driver S3 otomatis memakai bucket publik atau `AWS_PUBLIC_URL`.

### 3. Deployment memakai container FrankenPHP

Sediakan `Dockerfile` multi-stage:

- Tahap Node 22: `npm ci` dan `npm run build` untuk aset Vite/Wayfinder.
- Tahap FrankenPHP berbasis PHP 8.5 (sama dengan CI) dengan ekstensi `pdo_pgsql`, `pgsql`, `gd` dengan WebP, `exif`, `intl`, `zip`, `mbstring`, dan `opcache`.
- Salin aplikasi, `vendor` hasil `composer install --no-dev --optimize-autoloader`, serta `public/build`.
- `Caddyfile` menyajikan `public/` dan meneruskan request PHP ke `public/index.php`.
- `vercel.json` mengarahkan seluruh trafik ke container dan menetapkan batas durasi yang wajar.

`APP_KEY`, kredensial database, dan kredensial object storage diberikan sebagai environment Vercel, bukan dibakar ke image.

### 4. Neon: pooled untuk aplikasi, direct untuk migrasi dan seed

- Runtime Vercel: `DB_CONNECTION=pgsql`, `DB_URL=<endpoint pooled>?sslmode=require`, `DB_SSLMODE=require`. Session dan cache tetap memakai database melalui koneksi pooled.
- Migrasi dan seeding dijalankan satu kali dari lokal/CI dengan `DB_URL=<endpoint direct>`, bukan dari build Vercel. Ini menghindari migrasi berulang saat build dan masalah transaksi pada pooler.
- Seeding memakai `APP_ENV=local` atau `staging`, `DEMO_SEED=true`, `DEMO_SEED_PASSWORD`, `FILESYSTEM_BACKEND=s3`, dan kredensial bucket yang sama dengan Vercel. Setelah seed selesai, Vercel memakai `APP_ENV=production` dan `DEMO_SEED=false`.
- Region Vercel dan Neon sebaiknya berdekatan untuk menekan latensi demo.

Tidak perlu menambah koneksi database baru: `config/database.php` sudah membaca `DB_URL` dan `DB_SSLMODE`.

### 5. Cron dan queue dimatikan untuk demo, bukan dihapus

Vercel demo tidak dikonfigurasi dengan Cron dan tidak menjalankan queue worker. Set `QUEUE_CONNECTION=sync` pada environment demo agar job yang mungkin dipicu secara tidak sengaja tidak menumpuk. `routes/console.php`, job, command, dan migrasi `kost_file_cleanups` tetap dipertahankan untuk produksi.

Penghapusan berkas langsung tetap berjalan karena `DeleteKost` memanggil `cleanupFiles()` setelah transaksi. Jika penghapusan langsung gagal, baris cleanup tertinggal dan baru diproses saat cron/worker diaktifkan kembali. Ini batasan demo yang disepakati.

### 6. Unggahan tetap melalui body request

Tidak ada endpoint presigned upload baru. Form multipart tetap dikirim ke aplikasi. Di Vercel, total body request dibatasi platform 4.5 MB, jadi hanya berkas demo kecil yang diunggah. Demo lokal memakai batas `config/uploads.php` yang ada dan menjadi jalur untuk menunjukkan unggahan massal.

Konfigurasi PHP container harus cukup besar untuk batas aplikasi, tetapi batas platform Vercel tetap berlaku. Pesan `413` dari platform tidak dapat diubah menjadi pesan validasi Laravel tanpa direct upload; ini didokumentasikan sebagai batasan demo.

## Risks / Trade-offs

- **Batas 4.5 MB tetap terasa di Vercel** → gunakan berkas contoh kecil, dokumentasikan batas, dan arahkan unggahan massal ke demo lokal.
- **Kebijakan bucket publik salah** → foto tidak tampil; uji URL publik setelah deploy dan pastikan hanya bucket publik yang dapat dibaca publik.
- **ACL S3-compatible tidak didukung** → jangan set ACL per objek; gunakan bucket policy.
- **Konfigurasi endpoint/path-style Neon salah** → unggahan gagal; uji dengan kredensial Neon dan aktifkan path-style bila endpoint memerlukannya.
- **Koneksi pooled Neon bermasalah untuk transaksi tertentu** → migrasi dan seed selalu memakai direct; aplikasi memakai transaksi pendek.
- **Seeder tidak boleh berjalan di production** → seed memakai environment non-production dan database terisolasi; Vercel production memakai `DEMO_SEED=false`.
- **Cron/worker mati meninggalkan berkas yatim** → diterima untuk demo; aktifkan cron/worker saat produksi.
- **Ekstensi gambar kurang di container** → unggah foto gagal; uji konversi WebP di image FrankenPHP sebelum deploy.

## Migration Plan

1. Jalankan tes lokal dan pastikan mode `FILESYSTEM_BACKEND=local` tidak berubah.
2. Siapkan project Neon, bucket privat dan publik, lalu jalankan migrasi dan `DemoDataSeeder` memakai endpoint direct serta kredensial object storage.
3. Isi environment Vercel: `APP_ENV=production`, `APP_KEY`, `APP_URL`, `DB_URL` pooled, `FILESYSTEM_BACKEND=s3`, kredensial bucket, `QUEUE_CONNECTION=sync`, `DEMO_SEED=false`.
4. Deploy container, lalu uji: halaman publik, login, unggah foto kecil, buka dokumen privat, hapus kost, dan akses URL publik.
5. Rollback: kembalikan deployment Vercel sebelumnya. Perubahan object storage bersifat aditif; data lokal tidak tersentuh. Untuk database, gunakan snapshot/branch Neon sebelum migrasi berikutnya.

## Open Questions

Tidak ada; keputusan demo sudah ditetapkan. Detail operasional seperti ukuran berkas contoh dan nama bucket diisi saat implementasi.
