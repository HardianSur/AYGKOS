# Tasks

## 1. Skema dan fondasi

- [x] 1.1 Buat migrasi penambahan `deletion_requested_at`, `deletion_reason`, dan `deletion_rejection_reason` pada `kosts`, lalu tambahkan ketiganya ke `Kost` (fillable dan cast waktu); verifikasi `php artisan migrate` berhasil dan test memastikan kost baru memiliki ketiga kolom kosong.
- [x] 1.2 Tambah kemampuan `update`, `deactivate`, `activate`, `delete`, `requestDeletion`, `cancelDeletion`, `resubmit`, dan `reviewDeletion` pada `KostPolicy`; verifikasi test `tests/Feature/Owner/KostLifecyclePolicyTest.php` menolak pemilik lain, peran lain, akun nonaktif, dan akun belum terverifikasi.
- [x] 1.3 Buat helper notifikasi Admin aktif yang menulis satu baris per Admin; verifikasi test memastikan hanya Admin aktif menerima, pemilik tidak menerima, dan kegagalan penulisan membatalkan transaksi pemanggil.

## 2. Ubah kost

- [x] 2.1 Tulis `UpdateKostRequest` dengan allowlist `name`, `type`, `description`, `facilities`, `rules`, `photos`, `remove_photos`, `primary_photo_id`, dan `documents`; verifikasi test memastikan `address`, `city`, `latitude`, dan `longitude` tidak pernah masuk hasil validasi meskipun dikirim.
- [x] 2.2 Implementasi `UpdateKost` mengikuti pola `UpdateRoomType`: simpan foto baru lebih dulu, ubah baris dan pivot dalam transaksi, hapus berkas lama setelah commit, dan bersihkan berkas baru bila transaksi gagal; verifikasi test memastikan minimal satu foto tetap ada, foto utama tunggal, fasilitas dan peraturan tersinkron, dan tidak ada berkas yatim saat gagal.
- [x] 2.3 Batasi pemrosesan dokumen pada status `ditolak`: unggah ulang mengganti baris dan berkas lama, status lain mengabaikan masukan dokumen; verifikasi test memastikan dokumen kost `disetujui` tidak berubah dan berkas baru tidak tersimpan.
- [x] 2.4 Implementasi `Owner\KostController@edit` dan `@update` beserta route `GET/PUT /owner/kosts/{kost}`; verifikasi test HTTP menampilkan formulir terisi, menolak 403 untuk kost milik pemilik lain, dan mengalihkan kembali ke daftar dengan toast setelah simpan.
- [x] 2.5 Buat `owner/kosts/edit.tsx` berisi bidang terbatas, pengelolaan foto, dan unggah dokumen yang hanya tampil saat `ditolak`; verifikasi `npm run types:check`, `npm run check`, dan uji manual penyimpanan perubahan.

## 3. Nonaktif, aktif, dan ajukan ulang

- [x] 3.1 Implementasi `DeactivateKost` dan `ActivateKost` dengan conditional update `disetujui -> nonaktif` dan `nonaktif -> disetujui`; verifikasi test memastikan kost `ditangguhkan`, `menunggu_verifikasi`, dan `ditolak` ditolak, serta dua permintaan bersamaan tidak menimpa status.
- [x] 3.2 Tambah route dan aksi status pada `Owner\KostController`, lalu tampilkan kendali Nonaktifkan/Aktifkan pada kartu daftar; verifikasi `route:list --name=owner.kosts` memuat route status dan `npm run types:check` lulus.
- [x] 3.3 Implementasi `ResubmitKost` dengan conditional update `ditolak -> menunggu_verifikasi`, mengosongkan `status_reason`, `reviewed_by`, dan `reviewed_at`, lalu menulis notifikasi Admin dalam transaksi yang sama; verifikasi test memastikan status dan kolom peninjau kembali kosong serta notifikasi tercatat.
- [x] 3.4 Tampilkan tombol Ajukan ulang pada kost `ditolak` dan pastikan tidak muncul untuk status lain; verifikasi `npm run check` dan uji manual alur perbaikan lalu ajukan ulang.

## 4. Hapus dan permintaan hapus

- [x] 4.1 Implementasi `DeleteKost` yang mengumpulkan path berkas, menjalankan `forceDelete` dalam transaksi, lalu menghapus berkas setelah commit dengan kegagalan dicatat ke log; verifikasi test memastikan baris kost, foto, tipe kamar, dokumen, fasilitas, dan aturan hilang serta berkas terhapus.
- [x] 4.2 Verifikasi penghapusan tidak merusak referensi lain: aduan yang merujuk kost tetap ada dengan `kost_id` kosong dan notifikasi lama tetap tersimpan; verifikasi lewat test integrasi.
- [x] 4.3 Implementasi `RequestKostDeletion` dan `CancelKostDeletion` beserta route, dengan alasan permintaan opsional maksimal 500 karakter; verifikasi test memastikan permintaan hanya diterima untuk `disetujui`/`ditangguhkan`, tercatat, dapat dibatalkan, dan mengosongkan kolom terkait.
- [x] 4.4 Tegakkan pembekuan saat `deletion_requested_at` terisi pada ubah, nonaktif, aktif, ajukan ulang, dan permintaan hapus kedua; verifikasi test menolak kelima aksi dan membuktikan data tidak berubah.
- [x] 4.5 Tambah route hapus langsung dan keputusan permintaan pada `Owner\KostController`, lalu tampilkan aksi Hapus/Ajukan hapus/Batalkan pada kartu sesuai status dengan dialog konfirmasi; verifikasi `route:list` memuat route yang benar dan `npm run check` lulus.
- [x] 4.6 Verifikasi berkas ikut terhapus pada kedua jalur dan tidak ada akses `/storage/...` untuk dokumen; verifikasi lewat test `Storage::fake` dan pemeriksaan URL.

## 5. Penanganan Admin

- [x] 5.1 Tambah penanda permintaan hapus pada baris `Admin\KostController@index` dan penyaring `permintaan_hapus=1` yang dapat digabung dengan status dan tanggal serta bertahan pada paginasi; verifikasi test menampilkan hanya permintaan menunggu, mengabaikan nilai lain, dan mempertahankan filter pada halaman kedua.
- [x] 5.2 Tampilkan bagian permintaan hapus pada `admin/kosts/show.tsx` beserta alasan dan waktu, tombol Setujui dengan konfirmasi, dan formulir Tolak beralasan; verifikasi `npm run types:check` dan `npm run check`.
- [x] 5.3 Implementasi `Admin\KostDeletionController@approve` yang memakai conditional `whereNotNull('deletion_requested_at')` sebelum memanggil `DeleteKost` dan menulis notifikasi `kost_dihapus`; verifikasi test memastikan keputusan kedua ditolak dan hanya satu notifikasi keputusan tercatat.
- [x] 5.4 Implementasi `Admin\KostDeletionController@reject` dengan alasan wajib 10â€“500 karakter, mengosongkan penanda permintaan, menyimpan alasan penolakan, dan menulis notifikasi `permintaan_hapus_ditolak`; verifikasi test menolak alasan kosong dan membuktikan pemilik dapat mengelola kost kembali.
- [x] 5.5 Verifikasi Admin tidak dapat menghapus kost tanpa permintaan; verifikasi `route:list --name=admin.kosts` hanya memuat route keputusan dan test menolak penghapusan langsung.

## 6. Notifikasi

- [x] 6.1 Tambah penulisan notifikasi `pengajuan_kost` bagi seluruh Admin aktif di dalam transaksi `SubmitKost`; verifikasi test memastikan satu baris per Admin aktif, bukan untuk pemilik, dan kegagalan notifikasi membatalkan pengajuan.
- [x] 6.2 Tambah notifikasi `permintaan_hapus_kost` pada `RequestKostDeletion` dengan pesan yang memuat alasan bila ada; verifikasi test untuk permintaan beralasan dan tanpa alasan.
- [x] 6.3 Perluas `NotificationController@read` agar rujukan `kost` mengarah ke `admin.kosts.show` untuk Admin dengan fallback `admin.kosts.index` bila kost sudah tidak ada, dan tetap ke `owner.kosts.index` untuk pemilik; verifikasi test keempat kasus termasuk notifikasi yang sudah dibaca.
- [x] 6.4 Verifikasi pesan notifikasi keputusan hapus memuat nama kost dan alasan penolakan; verifikasi lewat test isi pesan dan `read_at` kosong pada notifikasi baru.

## 7. Dokumen versi

- [x] 7.1 Perbarui `docs/FunctionalRequirment/functional_requirment.md` ke V007 (V006 sudah berlaku): FR-KOS-03 bidang terbatas, FR-KOS-04 transisi nonaktif/aktif, FR-KOS-05 dua jalur hapus, FR-KOS-10 ajukan ulang, dan FR-NTF-02 notifikasi Admin serta keputusan hapus; verifikasi tidak ada FR lain yang berubah tanpa sengaja.
- [x] 7.2 Pensiunkan FR V006 yang sedang berlaku: salin ke `docs/FunctionalRequirment/logs/V006-functional_requirment.md`, tambahkan baris `release.md`, dan perbarui header versi; jangan menimpa arsip V004 yang sudah ada.
- [x] 7.3 Perbarui `docs/ERD/erd.md` ke V011 (V010 sudah berlaku): tiga kolom permintaan hapus pada `kosts` dan nilai `notifications.type` yang cocok dengan kode (`kost_disetujui`, `kost_ditolak`, `kost_ditangguhkan`, `pengajuan_kost`, `permintaan_hapus_kost`, `kost_dihapus`, `permintaan_hapus_ditolak`, `aduan_diperbarui`); verifikasi tabel enumerasi dan catatan kolom.
- [x] 7.4 Pensiunkan ERD V010 yang sedang berlaku: salin ke `docs/ERD/logs/V010-erd.md`, tambahkan baris `release.md`, dan perbarui header versi; jangan menimpa arsip V009 yang sudah ada.
- [x] 7.5 Perbarui `docs/ROADMAP.md` M2.2 menjadi selesai dan catat notifikasi pengajuan; verifikasi istilah dan status konsisten dengan FR V007 (V005 sudah dipensiunkan).

## 8. Integrasi dan gate

- [x] 8.1 Jalankan `composer test` (Pint, PHPStan level 7, Pest) dan pastikan seluruh pemeriksaan lulus.
- [x] 8.2 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`, lalu pastikan ketiganya lulus.
- [x] 8.3 Uji alur browser: ajukan kost, Admin menerima notifikasi dan membuka detail, pemilik mengubah foto, menonaktifkan dan mengaktifkan, menolak hanya lewat Admin; verifikasi tanpa galat konsol dan tanpa request gagal.
- [x] 8.4 Uji alur hapus: hapus langsung kost `ditolak`, ajukan hapus kost `disetujui`, batalkan, ajukan lagi, setujui lewat Admin, dan tolak permintaan pada kost lain; verifikasi berkas dan data turunannya benar-benar hilang atau tetap sesuai keputusan.
- [x] 8.5 Verifikasi keamanan: kost pemilik lain 403, route Admin 403 untuk peran lain, dokumen tidak dapat diakses tanpa tanda tangan, dan route hapus langsung tidak tersedia untuk `disetujui`/`ditangguhkan`.
- [x] 8.6 Pastikan diff tidak memuat perubahan di luar task dan tidak ada konflik tertinggal dengan `add-complaint-management` pada `NotificationController@read`; verifikasi lewat review diff dan `git status`.

## Workflow follow-up

- Arsipkan change setelah review dan seluruh gate hijau.
- Jalankan `openspec validate add-owner-kost-lifecycle --strict` sebelum arsip.
