# Tasks

## 1. Dependensi dan konfigurasi penyimpanan

- [x] 1.1 Tambahkan `league/flysystem-aws-s3-v3` lewat Composer dan pastikan `composer show league/flysystem-aws-s3-v3` berhasil serta `composer.lock` ikut diperbarui.
- [x] 1.2 Ubah `config/filesystems.php` agar `FILESYSTEM_BACKEND=local|s3` memilih driver untuk disk `local` dan `public`; pada mode S3 gunakan `AWS_PRIVATE_BUCKET` dan `AWS_PUBLIC_BUCKET` beserta endpoint, region, kredensial, dan opsi path-style yang sudah ada. Verifikasi dengan `php artisan tinker --execute="dump(config('filesystems.disks.local.driver'), config('filesystems.disks.public.driver'));"` pada kedua nilai environment.
- [x] 1.3 Tambahkan kunci environment baru ke `.env.example` (`FILESYSTEM_BACKEND`, `AWS_PRIVATE_BUCKET`, `AWS_PUBLIC_BUCKET`, `AWS_ENDPOINT`, `AWS_PUBLIC_URL`) dengan nilai contoh aman, lalu verifikasi tidak ada kredensial nyata yang masuk ke berkas.
- [x] 1.4 Tambahkan tes konfigurasi backend penyimpanan yang memastikan default lokal tetap memakai driver `local` dan konfigurasi S3 memakai bucket privat/publik yang benar; jalankan tes terkait sampai lulus.

## 2. Penyajian berkas publik dan privat

- [x] 2.1 Ubah `app/Support/PrivateFileUrl.php` agar memakai `Storage::disk('local')->temporaryUrl()` bila driver menyediakan temporary URL, dan tetap memakai route `storage.local` bertanda tangan relatif untuk driver lokal. Verifikasi `tests/Feature/Platform/PrivateFileUrlTest.php` tetap lulus.
- [x] 2.2 Tambahkan tes untuk cabang object storage dengan disk tiruan yang menyediakan temporary URL; pastikan URL yang dihasilkan memakai temporary URL dan masa berlaku 10 menit, lalu jalankan `php artisan test --filter=PrivateFileUrl`.
- [x] 2.3 Pastikan seluruh pemanggil URL publik tetap memakai `Storage::disk('public')->url($path)` tanpa URL tersimpan di basis data; verifikasi tes foto landing, profil, dan kost yang ada tetap lulus.

## 3. Container dan aset deployment Vercel

- [x] 3.1 Tambahkan `Dockerfile` multi-stage: tahap Node 22 menjalankan `npm ci` dan `npm run build`, tahap FrankenPHP PHP 8.5 memasang `pdo_pgsql`, `pgsql`, `gd` dengan WebP, `exif`, `intl`, `zip`, `mbstring`, dan `opcache`, lalu menyalin aplikasi serta aset hasil build. Verifikasi image berhasil dibangun dengan `docker build`.
- [x] 3.2 Tambahkan `Caddyfile` yang menyajikan `public/` dan meneruskan request PHP ke `public/index.php`; verifikasi container dapat menjalankan aplikasi dan endpoint `/up` merespons sukses.
- [x] 3.3 Tambahkan `vercel.json` untuk deployment container dan verifikasi berkas valid serta seluruh trafik diarahkan ke aplikasi.
- [x] 3.4 Dokumentasikan perintah build, deploy, environment Vercel, dan rollback di `docs/DEPLOYMENT.md`; verifikasi perintah yang ditulis dapat dijalankan sesuai urutan.

## 4. Operasi demo tanpa cron dan queue

- [x] 4.1 Pastikan konfigurasi demo Vercel tidak memuat Cron dan memakai `QUEUE_CONNECTION=sync`; catat di `docs/DEPLOYMENT.md` bahwa `routes/console.php`, job, command, dan migrasi cleanup tetap dipertahankan untuk produksi. Verifikasi tidak ada konfigurasi Cron pada `vercel.json`.
- [x] 4.2 Verifikasi penghapusan kost dan penggantian foto tetap menghapus berkas langsung tanpa scheduler/worker melalui tes `tests/Feature/Owner/KostFileCleanupTest.php` dan tes siklus kost yang relevan.
- [x] 4.3 Dokumentasikan batas unggahan demo: total body request Vercel maksimal 4.5 MB, unggahan massal hanya di lokal, dan `config/uploads.php` tidak diubah. Verifikasi pernyataan tersebut cocok dengan konfigurasi platform dan batas aplikasi.

## 5. Neon dan seeding demo

- [x] 5.1 Dokumentasikan dua koneksi Neon di `docs/DEPLOYMENT.md`: endpoint pooled untuk `DB_URL` aplikasi Vercel dan endpoint direct untuk migrasi serta seeding, termasuk `DB_SSLMODE=require`.
- [x] 5.2 Dokumentasikan perintah migrasi dan seeding satu kali dengan `APP_ENV` non-production, `DEMO_SEED=true`, `DEMO_SEED_PASSWORD`, `FILESYSTEM_BACKEND=s3`, dan kredensial bucket yang sama; verifikasi perintah tidak memakai `APP_ENV=production` dan tidak menulis kredensial ke repositori.
- [x] 5.3 Verifikasi hasil seeding ke Neon: jumlah data demo sesuai spesifikasi, path foto dan dokumen tersimpan di object storage, foto publik dapat diakses, dan tautan dokumen privat bertanda tangan berfungsi.

## 6. Pemeriksaan integrasi

- [x] 6.1 Jalankan `composer test`, `npm run check`, `npm run types:check`, dan `npm run build`; perbaiki semua kegagalan sebelum melanjutkan.
- [x] 6.2 Deploy preview Vercel dan uji halaman publik, login, unggah form kost dengan total body di bawah 4.5 MB, buka dokumen privat, hapus kost, serta akses foto publik. Catat hasil dan batasan yang muncul.
      Hasil (preview `https://aygkos-1vhdrzm89-hardiansurs-projects.vercel.app`): `/up` 200; `/`, `/kosts`, `/login`, `/register` 200 dengan aset `https://` (setelah `trustProxies`); halaman publik menampilkan foto dari bucket publik `aygkos-public` (200 `image/webp`); login `admin01@demo.aygkos.test` dan `pemilik001@demo.aygkos.test` berhasil; unggah kost (1 foto PNG + 2 PDF ~1.3 MB, total < 4.1 MB) berhasil tersimpan (foto WebP di bucket publik, 2 dokumen di bucket privat); `/admin/kosts/{id}` 200, dokumen privat lewat temporary URL 10 menit (200 `application/pdf`), akses langsung tanpa tanda tangan 403; hapus kost menghapus baris, foto, dan dokumen tanpa cron/worker. Batasan: `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY` dibuang container Vercel sehingga kredensial bucket harus memakai `FILESYSTEM_ACCESS_KEY_ID`/`FILESYSTEM_SECRET_ACCESS_KEY` (fallback `AWS_*` tetap untuk lokal); `APP_URL` Vercel masih `https://aygkos.vercel.app` sementara; URL deployment dilindungi Deployment Protection (uji lewat `vercel curl`); body > 4.5 MB ditolak `413` platform.
- [x] 6.3 Jalankan aplikasi lokal dengan konfigurasi default dan verifikasi foto, dokumen, serta lampiran aduan tetap memakai disk lokal; uji unggahan massal lokal sesuai batas `config/uploads.php`.

## Workflow follow-up

- Arsipkan change setelah review dan seluruh pemeriksaan integrasi selesai.
- Aktifkan kembali cron dan queue worker untuk lingkungan produksi di luar scope demo ini.
