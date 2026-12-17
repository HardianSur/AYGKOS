# Deployment — AYGKOS

> **Dokumen:** Deployment Demo Vercel + Neon
> **Status:** Aktif
> **Tujuan:** Menjelaskan cara membangun, men-deploy, dan mengoperasikan demo AYGKOS di Vercel (container FrankenPHP) dengan Neon PostgreSQL dan object storage, termasuk rollback dan batasan demo.

Dokumen ini melengkapi `docs/ARCHITECTURE.md` dan `docs/ROADMAP.md`. Cakupannya adalah **demo publik**, bukan produksi penuh: demo berjalan tanpa Cron Vercel dan tanpa queue worker.

---

## 1. Ringkasan arsitektur deployment

| Komponen | Nilai |
|---|---|
| Runtime aplikasi | Container FrankenPHP PHP 8.5 (`Dockerfile` di root) |
| Aset frontend | Vite di stage Node 22, hasil `public/build` disalin ke image |
| Basis data | Neon PostgreSQL 16 |
| Berkas privat | Bucket `aygkos-private` (Neon Object Storage, kompatibel S3) |
| Berkas publik | Bucket `aygkos-public` (baca publik di level bucket) |
| Queue | `QUEUE_CONNECTION=sync` (tanpa worker) |
| Scheduler | Tidak ada Cron Vercel |

Nama disk tetap `local` (privat) dan `public` (publik) di semua lingkungan. Perbedaan hanya pada driver yang dipilih `FILESYSTEM_BACKEND`:

- `FILESYSTEM_BACKEND=local` → disk filesystem lokal (`storage/app/private`, `storage/app/public`). Ini default dan dipakai di lokal/lerd serta pengujian.
- `FILESYSTEM_BACKEND=s3` → kedua disk memakai driver S3; `local` ke bucket privat, `public` ke bucket publik.

Tidak ada perubahan pada `Storage::disk('local')` / `Storage::disk('public')` di aplikasi, sehingga kode Action dan Model tidak bercabang per lingkungan.

---

## 2. Prasyarat

- Docker (untuk build image dan uji container lokal).
- Vercel CLI: `npx -y vercel@latest whoami` harus menampilkan akun, bukan `Logged out`.
- Project Neon dengan database demo terisolasi.
- Bucket `aygkos-private` dan `aygkos-public` beserta kredensial S3 (access key, secret, endpoint, region).

### 2.1 Dua koneksi Neon

Neon memberi dua endpoint yang berbeda peran. Jangan menukarnya.

| Peran | Variabel | Endpoint |
|---|---|---|
| Lalu lintas aplikasi Vercel | `DB_URL` | **pooled** (`...-pooler.c-<n>.<region>.aws.neon.tech`) |
| Migrasi dan seeding | `DATABASE_URL_UNPOOLED` | **direct** (`...c-<n>.<region>.aws.neon.tech`, tanpa `-pooler`) |

Keduanya memakai `DB_SSLMODE=require`. Aplikasi memakai transaksi pendek sehingga aman di pooler; migrasi dan seeding dijalankan dari satu koneksi dan memakai endpoint direct agar tidak terkena batas transaksi pooler.

`config/database.php` sudah membaca `DB_URL` (fallback `DATABASE_URL`) dan `DB_SSLMODE`, jadi tidak perlu menambah koneksi baru.

---

## 3. Build dan uji image lokal

```bash
docker build -t aygkos:demo .
```

Image multi-stage:

1. `vendor` — `composer install --no-dev --optimize-autoloader` di FrankenPHP PHP 8.5, ekstensi `pdo_pgsql`, `pgsql`, `gd` (WebP), `exif`, `intl`, `zip`, `mbstring`, `opcache`.
2. `assets` — Node 22 + PHP CLI Debian (`php8.4-cli`) menjalankan `npm ci` lalu `npm run build`. PHP CLI wajib karena plugin Wayfinder memanggil `php artisan wayfinder:generate`.
3. `app` — menyalin aplikasi, `vendor`, dan `public/build`, memasang `Caddyfile`, membuat direktori `storage`, symlink `public/storage`, lalu merespons pada port 80 (`PORT` bila platform menetapkannya).

Uji container dengan environment nyata:

```bash
docker run -d --name aygkos-demo -p 8089:80 \
  --env-file .env \
  -e APP_ENV=production -e APP_DEBUG=false -e QUEUE_CONNECTION=sync \
  aygkos:demo

curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8089/up   # 200
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8089/      # 200
```

`/up` adalah health check dari `bootstrap/app.php` dan dipakai `HEALTHCHECK` image.

---

## 4. Environment Vercel

Setel lewat dashboard Vercel atau CLI (`vercel env add <NAMA>`), bukan dibakar ke image. Nilai rahasia hanya ada di environment Vercel.

**Wajib:**

```text
APP_NAME=AYGKOS
APP_ENV=production
APP_DEBUG=false
APP_KEY=<hasil php artisan key:generate --show>
APP_URL=https://<domain-vercel>

DB_CONNECTION=pgsql
DB_URL=<endpoint pooled Neon>?sslmode=require
DB_SSLMODE=require

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr

FILESYSTEM_BACKEND=s3
FILESYSTEM_ACCESS_KEY_ID=<kredensial bucket>
FILESYSTEM_SECRET_ACCESS_KEY=<kredensial bucket>
AWS_ENDPOINT_URL_S3=https://<endpoint-object-storage>
AWS_REGION=<region>
AWS_PRIVATE_BUCKET=aygkos-private
AWS_PUBLIC_BUCKET=aygkos-public
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_PUBLIC_URL=<url-publik-bucket, tanpa garis miring penutup>

DEMO_SEED=false
```

**Catatan:**

- `LOG_CHANNEL=stderr` agar log terbaca di observability Vercel; filesystem instance tidak persisten.
- Pakai `FILESYSTEM_ACCESS_KEY_ID`/`FILESYSTEM_SECRET_ACCESS_KEY` di Vercel; container Vercel membuang `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY` sehingga SDK jatuh ke instance profile. `AWS_*` tetap diterima sebagai fallback di lokal.
- `AWS_PUBLIC_URL` dipakai `Storage::disk('public')->url()`; isi dengan `https://<endpoint>/aygkos-public`. `AWS_ENDPOINT` juga diterima sebagai alias `AWS_ENDPOINT_URL_S3`.
- `SESSION_DRIVER=database`/`CACHE_STORE=database` tidak membutuhkan layanan tambahan; keduanya memakai koneksi pooled.

---

## 5. Migrasi dan seeding (sekali, dari lokal/CI)

Migrasi dan seed **tidak** dijalankan dari build Vercel. Jalankan sekali dari mesin yang punya akses ke endpoint direct Neon dan kredensial bucket. `DemoDataSeeder` menolak `APP_ENV=production`, jadi gunakan environment non-production secara eksplisit.

```bash
export APP_ENV=staging
export DB_CONNECTION=pgsql
export DB_URL="$DATABASE_URL_UNPOOLED"
export DB_SSLMODE=require
export FILESYSTEM_BACKEND=s3
export DEMO_SEED=true
export DEMO_SEED_PASSWORD='<kata-sandi-demo-minimal-8-karakter>'

php artisan migrate --force
php artisan db:seed --class=DemoDataSeeder --force
```

Sebelum perintah di atas, isi kredensial bucket (`FILESYSTEM_ACCESS_KEY_ID`, `FILESYSTEM_SECRET_ACCESS_KEY` atau `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_ENDPOINT_URL_S3`, `AWS_REGION`, `AWS_PRIVATE_BUCKET`, `AWS_PUBLIC_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`) di environment shell atau `.env` lokal yang gitignored — **bukan** di repositori.

Seeder menulis baris demo sekaligus aset foto ke bucket publik dan dokumen ke bucket privat, memakai koneksi yang sama seperti aplikasi. Setelah selesai, Vercel memakai `APP_ENV=production` dan `DEMO_SEED=false`; aset hasil seed tetap dapat disajikan tanpa menjalankan seeder lagi.

Verifikasi hasil seed (jalankan dengan environment yang sama):

```bash
php artisan tinker --execute="dump(
  DB::table('users')->count(),
  DB::table('kosts')->count(),
  DB::table('photos')->count(),
  DB::table('kost_documents')->count(),
  Storage::disk('public')->url(DB::table('photos')->value('photo_path'))
);"
```

Buka URL publik yang tercetak; harus mengembalikan gambar tanpa autentikasi. Untuk dokumen privat, tautan harus berasal dari `App\Support\PrivateFileUrl::for($path)` (temporary URL 10 menit), bukan URL bucket langsung.

---

## 6. Deploy dan rollback

Deploy pertama kali butuh penetapan framework container karena proyek ini bukan framework yang dikenali Vercel:

```bash
npx -y vercel@latest link
npx -y vercel@latest project update --framework container --yes
npx -y vercel@latest deploy            # preview
npx -y vercel@latest deploy --prod     # produksi
```

`vercel.json` menetapkan `"framework": "container"`, region `sin1` (Singapura, dekat Neon `ap-southeast-1`), dan `fluid: true`. Seluruh trafik diarahkan ke container; tidak ada `crons`.

### Alur branch Git

Deployment otomatis hanya dipicu oleh dua branch:

| Branch | Environment Vercel | Peran |
| --- | --- | --- |
| `main` | Preview | Semua perubahan masuk lewat PR ke `main`; hasilnya hanya preview deployment. |
| `prod` | Production | Branch rilis. Push/merge ke `prod` membangun deployment Production. |

Branch lain tidak di-deploy. Ini diatur oleh `git.deploymentEnabled` di `vercel.json` (`"*": false`, `"main": true`, `"prod": true`) dan Production Branch proyek Vercel yang diarahkan ke `prod`:

```bash
npx -y vercel@latest project update --git-branch prod
```

Alur rilis: merge fitur → PR ke `main` (preview, cek CI) → merge `main` ke `prod` → deployment Production otomatis. Karena rule ada di `vercel.json`, branch lama yang belum memuat file itu masih bisa memicu deployment saat di-push; buat branch baru dari `main`/`prod` setelah perubahan ini masuk.

**Rollback:** buka dashboard Vercel → Deployments → deployment sebelumnya → *Promote to Production*, atau `npx -y vercel@latest rollback <url-deployment>`. Perubahan object storage bersifat aditif sehingga rollback aplikasi tidak menghapus berkas. Untuk basis data, buat snapshot/branch Neon sebelum migrasi berikutnya lalu pulihkan branch tersebut bila perlu.

---

## 7. Batasan demo

### 7.1 Tanpa Cron dan queue worker

`vercel.json` sengaja tidak memuat `crons`, dan demo memakai `QUEUE_CONNECTION=sync`. Konsekuensi:

- Hapus kost dan ganti foto tetap membersihkan berkas secara langsung: `DeleteKost` memanggil `cleanupFiles()` setelah transaksi, dan penggantian foto menghapus berkas lama setelah penyimpanan baru berhasil.
- Bila penghapusan langsung gagal, kegagalan dicatat di `kost_file_cleanups` dan baris data utama tetap berubah. Berkas yatim baru dibersihkan saat Cron/queue diaktifkan kembali.
- `routes/console.php` (`kost:process-file-cleanups` setiap menit), job `ProcessKostFileCleanup`/`DispatchKostFileCleanups`, command terkait, dan migrasi `kost_file_cleanups` **tetap dipertahankan** untuk produksi. Jangan menghapusnya saat menyiapkan demo.

### 7.2 Batas unggahan 4.5 MB

Vercel Functions menerima body request maksimal **4.5 MB** per request. Batas ini berlaku untuk seluruh body multipart (foto + dokumen + lampiran sekaligus), bukan per berkas. Body request di atas batas ditolak platform dengan `413 FUNCTION_PAYLOAD_TOO_LARGE` sebelum aplikasi berjalan, sehingga tidak ada berkas tersimpan dan tidak ada path baru di basis data.

- `config/uploads.php` **tidak diubah**: foto 3 MB, dokumen verifikasi 5 MB, lampiran aduan 5 MB (maksimal 3).
- PHP container disetel di atas batas aplikasi (`upload_max_filesize=6M`, `post_max_size=8M`), tetapi batas platform Vercel tetap yang berlaku di demo.
- Karena itu unggahan massal (banyak foto atau PDF besar) hanya didemonstrasikan di lingkungan lokal, yang tetap memakai batas `config/uploads.php`.
- Pesan `413` berasal dari platform dan tidak bisa diubah menjadi pesan validasi Laravel tanpa direct upload ke object storage (di luar scope).

### 7.3 Filesystem tidak persisten

Container Vercel memakai filesystem sementara: jangan menulis berkas yang harus bertahan ke disk. Semua berkas pengguna harus melalui `Storage::disk('local')` atau `Storage::disk('public')` agar pada `FILESYSTEM_BACKEND=s3` tersimpan di object storage.

---

## 8. Pemeriksaan setelah deploy

1. `GET /up` → `200`.
2. Halaman publik (`/`, `/kosts`) tampil dengan foto dari `AWS_PUBLIC_URL`.
3. Login akun demo berhasil.
4. Buat/ubah kost dengan total body di bawah 4.5 MB: foto tersimpan sebagai WebP, dua dokumen wajib tersimpan.
5. Buka dokumen privat lewat tautan `PrivateFileUrl` (harus berupa temporary URL) dan pastikan akses langsung tanpa tanda tangan ditolak.
6. Hapus kost: baris serta berkas foto/dokumen hilang tanpa Cron maupun worker.

---

## 9. Lingkungan lokal

Tanpa perubahan environment, lokal tetap memakai `FILESYSTEM_BACKEND=local` (default) dan `QUEUE_CONNECTION=database`. Gunakan lokal untuk mendemonstrasikan unggahan massal sesuai `config/uploads.php`. Untuk mencoba mode object storage di lokal, setel `FILESYSTEM_BACKEND=s3` beserta kredensial bucket; pengujian otomatis tetap dipaksa `local` lewat `phpunit.xml`.
