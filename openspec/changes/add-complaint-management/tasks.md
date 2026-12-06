# Tasks

## 1. Fondasi akses dan katalog

- [ ] 1.1 Tambah `Kost::scopeTampilKatalog()` (disetujui + pemilik aktif) dan susun `scopeTampilPublik()` di atasnya dengan syarat kamar tersedia; verifikasi `tests/Feature/Complaint/KostCatalogScopeTest.php` membuktikan kost penuh tetap masuk katalog aduan tetapi tidak masuk pencarian publik.
- [ ] 1.2 Buat `ComplaintPolicy` dengan kemampuan `create`, `viewAny`, `view`, `viewAnyAsAdmin`, `viewAsAdmin`, dan `respondAsAdmin`; verifikasi `tests/Feature/Complaint/ComplaintPolicyTest.php` menolak akun nonaktif, belum terverifikasi, peran salah, dan aduan milik pengguna lain.
- [ ] 1.3 Daftarkan route `/complaints` (`index`, `create`, `store`, `kosts`, `show`) pada grup `auth, verified, role:customer,pemilik_kost` dan `/admin/complaints` (`index`, `show`, `respond`) pada grup `auth, verified, role:admin`, dengan `complaints/kosts` sebelum `complaints/{complaint}`; verifikasi `php artisan route:list --name=complaints` menampilkan seluruh route dan middleware yang benar.

## 2. Pengajuan aduan

- [ ] 2.1 Tulis `StoreComplaintRequest` dengan aturan kategori, judul 255, deskripsi 5000, `kost_id` wajib hanya untuk `laporan_kost`, dan lampiran opsional maksimal 3 berkas 5 MB JPG/JPEG/PNG/PDF; ubah `ComplaintAttachmentUploadRequest` menjadi `nullable`; verifikasi test validasi menolak kategori asing, judul kosong, deskripsi berlebih, laporan kost tanpa kost, kost nonpublik, lampiran keempat, berkas 5 MB lebih, dan DOCX.
- [ ] 2.2 Implementasi `SubmitComplaint`: buat aduan berstatus `baru` atas nama pengguna sesi, simpan lampiran ke disk `local` pada `complaints/{id}/`, dan hapus berkas yang sudah tertulis bila terjadi `Throwable`; verifikasi test dengan `Storage::fake('local')` mencakup aduan tanpa lampiran, tiga lampiran tersimpan, `user_id`/`status` dari klien diabaikan, dan `kost_id` dikosongkan untuk kategori non-kost.
- [ ] 2.3 Verifikasi pembersihan berkas saat penyimpanan gagal: buat nama berkas asli melebihi 255 karakter agar insert lampiran gagal, lalu pastikan tidak ada baris aduan maupun berkas tersisa di `Storage::fake('local')`.
- [ ] 2.4 Implementasi `ComplaintController@create`, `@store`, dan `@kosts`; endpoint pencarian mengembalikan maksimal 10 kost `{id, name, city}` dari katalog, minimal dua karakter, dan menolak peran lain; verifikasi test HTTP untuk Guest, Customer, Pemilik Kost, Admin, pencarian, serta redirect dan toast setelah simpan.
- [ ] 2.5 Buat halaman `customer/complaints/create.tsx`, `owner/complaints/create.tsx`, dan komponen formulir bersama di `resources/js/components/complaints/` dengan pilihan kategori, combobox kost yang hanya muncul untuk `laporan_kost`, dan input maksimal tiga lampiran; verifikasi `npm run types:check`, `npm run check`, dan uji manual combobox mencari nama/kota.
- [ ] 2.6 Catat `customer/complaints/*` sebagai layout `null` di `resources/js/app.tsx` dan pastikan pembungkus Customer memakai `LandingNavbar`; verifikasi halaman Customer tampil dengan navbar publik dan halaman Pemilik Kost tampil di `AppLayout`.

## 3. Riwayat dan detail pengguna

- [ ] 3.1 Implementasi `ComplaintController@index` dan `@show`: hanya aduan milik pengguna, terbaru dulu, sepuluh per halaman, kost dan lampiran dimuat tanpa N+1, lampiran memakai `PrivateFileUrl::for`; verifikasi test menampilkan dua aduan sendiri, menyembunyikan aduan pengguna lain, dan menjawab 403 pada detail orang lain.
- [ ] 3.2 Buat halaman `customer/complaints/{index,show}.tsx`, `owner/complaints/{index,show}.tsx`, dan komponen daftar/detail bersama berisi status `Baru`/`Diproses`/`Selesai`, tanggal, potongan tanggapan, tautan lampiran bertanda tangan, serta keadaan kosong; verifikasi `npm run types:check` dan `npm run check`.
- [ ] 3.3 Pastikan tidak ada route ubah atau hapus aduan dan tidak ada aksi tersebut pada halaman; verifikasi `php artisan route:list --name=complaints` tidak memuat `PUT`, `PATCH`, atau `DELETE` untuk aduan pengguna.

## 4. Penanganan Admin

- [ ] 4.1 Implementasi `Admin\ComplaintController@index` dengan seluruh aduan, urutan terbaru, paginasi 10 + `withQueryString()`, serta filter `status` dan `category` yang tidak dikenal diabaikan; verifikasi test kombinasi filter, paginasi dua halaman, dan filter bertahan pada URL.
- [ ] 4.2 Implementasi `Admin\ComplaintController@show` dengan nama/email pengadu, kategori, judul, deskripsi, kost terkait bila ada, status, tanggapan sebelumnya, dan lampiran bertanda tangan; verifikasi test peran lain mendapat 403 dan data aduan tanpa kost tetap tampil.
- [ ] 4.3 Tulis `RespondComplaintRequest` (status wajib salah satu `baru`/`diproses`/`selesai`, tanggapan wajib maksimal 5000) dan `RespondToComplaint` yang mengisi `admin_response`, `handled_by`, `responded_at`, mengganti status, lalu menulis notifikasi `aduan_diperbarui` bagi pengadu dalam satu transaksi; verifikasi test status berubah, kolom terisi, tanggapan lama tergantikan, status tidak sah ditolak, dan tanggapan kosong ditolak.
- [ ] 4.4 Verifikasi transaksi tanggapan: pasang listener `Notification::creating` yang melempar exception, kirim tanggapan, lalu pastikan status dan `admin_response` tidak berubah serta tidak ada notifikasi tersimpan.
- [ ] 4.5 Buat halaman `admin/complaints/index.tsx` dan `show.tsx` dengan filter status/kategori, tabel berpaginasi, detail, dan formulir tanggapan; verifikasi `npm run types:check`, `npm run check`, dan uji manual filter serta simpan tanggapan.
- [ ] 4.6 Pastikan Admin tidak dapat mengubah isi aduan atau menghapusnya; verifikasi `php artisan route:list --name=admin.complaints` hanya memuat `index`, `show`, dan `respond`.

## 5. Notifikasi dan navigasi

- [ ] 5.1 Perluas `NotificationController@read` agar `reference_type` `complaint` mengarah ke detail aduan, `kost` tetap ke daftar kost, dan rujukan lain kembali ke daftar notifikasi; verifikasi test menandai `read_at`, redirect aduan, redirect kost, dan permintaan notifikasi pengguna lain ditolak.
- [ ] 5.2 Tambah item "Aduan Saya" pada dropdown `LandingNavbar` untuk Customer dan item "Aduan Saya" pada `AppSidebar` untuk Pemilik Kost, serta item "Aduan" untuk Admin; verifikasi `npm run types:check`, `npm run check`, dan uji manual bahwa setiap peran melihat satu pintu masuk yang benar.
- [ ] 5.3 Pastikan navbar publik tetap hanya Beranda, Cari Kost, dan Favorit sesuai FR-FAV-05; verifikasi uji manual pada layar desktop dan kecil tidak menampilkan menu keempat.

## 6. Dokumen dan pemeriksaan integrasi

- [ ] 6.1 Perbarui `docs/ROADMAP.md`: M4.1 menjadi `Selesai` setelah gate hijau, bagian notifikasi aduan M4.2 ditandai selesai, dan istilah "Kendala Teknis" diganti "Kendala Sistem"; verifikasi tidak ada perubahan `docs/FunctionalRequirment/functional_requirment.md` maupun `docs/ERD/erd.md`, sehingga tidak ada versi baru, arsip `logs/`, atau baris `release.md` yang diperlukan.
- [ ] 6.2 Jalankan `composer test` (Pint, PHPStan level 7, Pest) dan pastikan seluruh pemeriksaan lulus.
- [ ] 6.3 Jalankan `npm run check`, `npm run types:check`, dan `npm run build`, lalu pastikan ketiganya lulus.
- [ ] 6.4 Uji alur browser: Customer mengajukan aduan tanpa lampiran dan dengan tiga lampiran, Pemilik Kost mengajukan aduan, Admin menyaring lalu menanggapi, pengadu melihat tanggapan dan membuka notifikasi yang mengarah ke detail; verifikasi tanpa galat konsol dan tanpa request gagal.
- [ ] 6.5 Verifikasi keamanan integrasi: lampiran tanpa tanda tangan 403, aduan pengguna lain 403, route Admin 403 untuk peran lain, berkas aduan tidak tersedia lewat `/storage/...` publik, dan `route:list` tidak memuat route hapus.

## Workflow follow-up

- Arsipkan change setelah review dan seluruh gate hijau.
- Jalankan `openspec validate add-complaint-management --strict` sebelum arsip.