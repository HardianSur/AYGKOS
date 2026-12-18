# Proposal

## Why

Customer saat ini menerima notifikasi `aduan_diperbarui` di basis data ketika Admin menanggapi aduannya, tetapi tidak pernah melihatnya: halaman Customer tidak memasang lonceng notifikasi, menu pengguna navbar publik tidak punya tautan ke `/notifications`, dan halaman notifikasi merender bingkai aplikasi milik Pemilik Kost/Admin. FR-NTF-01 menyatakan Customer termasuk penerima daftar notifikasi in-app, sehingga celah ini adalah ketidaksesuaian perilaku, bukan fitur baru.

## What Changes

- Navbar publik (`LandingNavbar`) menampilkan lonceng notifikasi yang sama dengan header aplikasi bagi pengguna yang sudah masuk: badge jumlah belum dibaca, daftar singkat lima notifikasi terbaru, tautan "Lihat semua" ke `/notifications`, polling berkala, dan toast untuk notifikasi baru selama tab terlihat.
- Menu pengguna pada navbar publik menambahkan item "Notifikasi" menuju `/notifications`.
- Halaman `/notifications` bagi Customer memakai bingkai publik (`LandingNavbar`) alih-alih sidebar aplikasi yang hanya menampilkan menu Dashboard kosong. Pemilik Kost dan Admin tetap memakai `AppLayout`.
- Redirect setelah membuka notifikasi aduan tetap ke detail aduan pengadu; notifikasi yang tidak dikenali tetap kembali ke daftar notifikasi.
- Navbar publik tetap tiga menu (Beranda, Cari Kost, Favorit) sesuai FR-FAV-05; lonceng adalah kendali ikon terpisah, bukan menu keempat.

## Capabilities

### New Capabilities

- (tidak ada)

### Modified Capabilities

- `notification/inbox`: Purpose mencakup Customer; requirement lonceng header dan item menu diperluas ke navbar publik; halaman `/notifications` Customer memakai bingkai publik.
- `landing/home`: requirement navbar menyesuaikan bahwa pengguna masuk melihat kendali lonceng notifikasi selain identitas akun dan kendali keluar.

## Impact

- Frontend: `resources/js/components/landing/landing-navbar.tsx`, `resources/js/components/notification-bell.tsx` (kemungkinan penyesuaian kelas/tidak ada perubahan intensional), `resources/js/pages/notifications/index.tsx`, `resources/js/app.tsx` (resolver layout).
- Tests: `tests/Feature/Notification/NotificationInboxTest.php` atau test Inertia/props baru; test yang memeriksa navbar landing.
- Dokumen: FR-NTF-01 dan FR-NTF-02 sudah mencakup Customer, tidak ada perubahan `docs/FunctionalRequirment/functional_requirment.md` maupun `docs/ERD/erd.md` sehingga tidak perlu kenaikan versi dokumen.
- Tidak ada perubahan basis data, route, model, controller, atau Action backend.
