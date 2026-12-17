# demo-deployment Specification

## Purpose

Menetapkan perilaku deployment demo publik di Vercel dengan Neon PostgreSQL dan object storage, termasuk batas unggahan, operasi tanpa cron/queue worker, dan isolasi seeding demo, sambil mempertahankan lokal sebagai jalur demo unggahan penuh.

## Requirements

### Requirement: Batas body request unggahan demo

Pada demo Vercel, unggahan SHALL dikirim melalui body request aplikasi dengan total ukuran body maksimal 4.5 MB per request. Request yang melebihi batas SHALL ditolak tanpa menyimpan berkas atau mencatat path pada basis data. Lingkungan lokal SHALL tetap memproses unggahan sesuai batas aplikasi.

#### Scenario: Unggahan kecil berhasil di Vercel

- **WHEN** Pemilik Kost mengirim form kost berisi foto dan dua dokumen PDF yang total body request-nya di bawah 4.5 MB pada demo Vercel
- **THEN** data kost tersimpan, foto dikonversi ke WebP, dan kedua dokumen tersimpan serta dapat diakses

#### Scenario: Request melebihi batas ditolak

- **WHEN** total body request unggahan pada demo Vercel melebihi 4.5 MB
- **THEN** request ditolak dan tidak ada berkas tersimpan atau path baru yang tercatat pada basis data

#### Scenario: Unggahan massal tetap tersedia di lokal

- **WHEN** form kost berisi banyak foto atau dokumen PDF berukuran besar diunggah pada lingkungan lokal
- **THEN** seluruh unggahan diproses sesuai batas tipe dan ukuran aplikasi

### Requirement: Demo berjalan tanpa cron dan queue worker

Sistem demo SHALL menyelesaikan operasi utama unggah, ubah, dan hapus kost beserta berkasnya tanpa bergantung pada scheduler atau queue worker. Penghapusan berkas langsung SHALL tetap berjalan, sedangkan percobaan ulang pembersihan berkas yatim tidak diwajibkan selama mode demo.

#### Scenario: Hapus kost tanpa cron atau queue worker

- **WHEN** Pemilik Kost menghapus kost saat scheduler dan queue worker tidak aktif
- **THEN** baris kost beserta foto dan dokumennya terhapus

#### Scenario: Ganti foto tanpa queue worker

- **WHEN** Pemilik Kost mengganti foto kost saat queue worker tidak aktif
- **THEN** foto baru tersimpan dan foto lama terhapus setelah penyimpanan berhasil

#### Scenario: Pembersihan ulang tidak menghalangi alur utama

- **WHEN** penghapusan berkas langsung gagal pada mode demo
- **THEN** kegagalan dicatat tanpa membatalkan perubahan data, dan berkas yatim dapat dibersihkan saat cron dan queue worker diaktifkan kembali

### Requirement: Seeding demo untuk deployment Vercel

Data demo untuk deployment Vercel SHALL diisikan ke basis data Neon demo yang terisolasi dengan lingkungan non-production dan object storage aktif, lalu aplikasi dijalankan sebagai production. Seeder demo SHALL tetap menolak berjalan saat `APP_ENV=production`.

#### Scenario: Seeding menulis aset ke object storage

- **WHEN** seeder demo dijalankan dengan `APP_ENV` non-production, basis data Neon demo terisolasi, dan konfigurasi object storage aktif
- **THEN** baris demo serta aset foto dan dokumen tersimpan pada object storage yang dikonfigurasi

#### Scenario: Aplikasi production menyajikan aset hasil seed

- **WHEN** aplikasi Vercel dijalankan dengan `APP_ENV=production` setelah seeding selesai
- **THEN** foto publik dan tautan dokumen privat dapat diakses tanpa menjalankan seeder lagi

#### Scenario: Seeder menolak lingkungan production

- **WHEN** seeder demo dijalankan dengan `APP_ENV=production`
- **THEN** seeder berhenti tanpa menulis data demo atau aset
