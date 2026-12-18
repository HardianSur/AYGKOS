# Tasks

## 1. Lonceng notifikasi di navbar publik

- [x] 1.1 Tambahkan prop `className` opsional pada `resources/js/components/notification-bell.tsx` dan gabungkan ke tombol trigger lewat `cn()`, lalu verifikasi `npm run types:check` lolos dan tampilan header aplikasi tidak berubah (kelas bawaan tetap dipakai saat prop tidak diberikan).
- [x] 1.2 Pasang `<NotificationBell className="h-11 w-11 focus-visible:ring-offset-surface" />` di `resources/js/components/landing/landing-navbar.tsx` hanya saat `user !== null`, di sebelah tombol tema, lalu verifikasi `npm run check` dan `npm run types:check` lolos.
- [x] 1.3 Tambahkan item menu "Notifikasi" menuju `notifications.index` di dropdown pengguna `LandingNavbar` (dengan ikon `Bell`) untuk semua pengguna masuk, lalu verifikasi sebagai Customer dan Pemilik Kost item tampil dan mengarah ke `/notifications`, serta tamu tidak melihat lonceng maupun item tersebut.

## 2. Halaman notifikasi berpagar publik untuk Customer

- [x] 2.1 Perluas callback `layout` di `resources/js/app.tsx` menjadi `(name, page)` dan kembalikan `null` untuk `notifications/index` saat `page.props.auth.user?.role === 'customer'`, lalu verifikasi `npm run types:check` lolos.
- [x] 2.2 Bungkus isi `resources/js/pages/notifications/index.tsx` dengan `ComplaintPublicShell` saat peran pengguna Customer (tetap tanpa bingkai saat layout `AppLayout` digunakan), dan netralkan teks keadaan kosong agar berlaku untuk Customer maupun Pemilik Kost; verifikasi `npm run check` dan `npm run types:check` lolos serta halaman `/notifications` Customer tampil dengan navbar publik dan toast berfungsi.
- [x] 2.3 Tambahkan test Pest di `tests/Feature/Notification/NotificationInboxTest.php` yang memastikan Customer dapat membuka `/notifications`, hanya melihat notifikasi miliknya, dan notifikasi `aduan_diperbarui` miliknya tampil; verifikasi test tersebut dan test notifikasi lain lolos lewat `php artisan test --filter=Notification`.

## 3. Pemeriksaan menyeluruh

- [x] 3.1 Jalankan `composer test`, `npm run check`, `npm run types:check`, dan `npm run build`; perbaiki semua kegagalan sampai seluruh gate hijau.

## Workflow follow-up

- Arsipkan change setelah review disetujui dan seluruh task selesai.
