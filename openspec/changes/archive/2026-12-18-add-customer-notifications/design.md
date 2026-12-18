# Design

## Context

Lihat `proposal.md` — Why. Kondisi pendukung:

- Backend notifikasi sudah lengkap untuk semua peran: `NotificationController` (`index`, `unread`, `read`, `readAll`) berada di grup `auth` + `verified`, `MarkNotificationRead` memeriksa kepemilikan, dan notifikasi `aduan_diperbarui` beralih ke `complaints.show` untuk pengadu. `RespondToComplaint` sudah menulis notifikasi bagi pengadu (Customer atau Pemilik Kost).
- `NotificationBell` reusable: polling 30 detik, toast via `sonner` (global di `resources/js/app.tsx`), marker sesi di sessionStorage, berhenti saat tab tersembunyi. Saat ini dipasang hanya di `AppHeader` dan `AppSidebarHeader`.
- Halaman Customer (`landing`, `search`, `kosts/*`, `customer/favorites/index`, `customer/complaints/*`, `customer/profile`) memakai layout `null` dan memasang `LandingNavbar` sendiri; halaman aduan memakai `ComplaintPublicShell`.
- `LandingNavbar` menampilkan tautan menu publik (Beranda, Cari Kost, Favorit untuk tamu/Customer) dan dropdown pengguna. FR-FAV-05 mewajibkan navbar publik tiga menu.
- `notifications/index` saat ini mendapat layout default `AppLayout`; bagi Customer, `AppSidebar` hanya merender item Dashboard sehingga bingkainya salah.
- `NotificationBell` memakai ukuran tombol `h-9 w-9` dan ring offset `canvas`, sedangkan kendali navbar landing berukuran 44px dengan ring offset `surface`.

## Goals / Non-Goals

**Goals:**

- Customer melihat lonceng notifikasi, badge belum dibaca, daftar singkat, toast, item menu "Notifikasi", dan halaman `/notifications` dalam bingkai publik.
- Reuse `NotificationBell` dan pola yang sudah ada tanpa mengubah backend, route, atau skema.

**Non-Goals:**

- Tidak menambah jenis notifikasi baru atau memperluas penulis notifikasi.
- Tidak mengubah perilaku Pemilik Kost dan Admin selain memakai bingkai yang sudah ada.
- Tidak menjadikan "Notifikasi" tautan menu keempat navbar publik.
- Tidak mengubah layout halaman Customer lain.

## Decisions

**1. Lonceng sebagai kendali ikon di `LandingNavbar`, terpisah dari tautan menu.**
Ditempatkan di sebelah tombol ganti tema, dirender hanya saat `user !== null`, memakai `NotificationBell` yang sama. Mempertahankan tiga tautan menu sesuai FR-FAV-05; alternatif menambah menu keempat ditolak karena melanggar FR tersebut.

**2. `NotificationBell` menerima prop `className` opsional.**
Navbar landing perlu ukuran sasaran sentuh 44px (`h-11 w-11`) dan ring offset `surface` agar konsisten dengan tombol tema di sebelahnya. `className` digabung lewat `cn()`; tanpa prop, tampilan header aplikasi tidak berubah.

**3. Item "Notifikasi" di dropdown pengguna `LandingNavbar` untuk semua pengguna masuk.**
Meniru `UserMenuContent` di header aplikasi; diletakkan sebelum item lain di grup menu. Bagi Customer, urutannya: Notifikasi, Aduan Saya, Profil, Keluar; bagi Pemilik Kost/Admin: Dashboard, Notifikasi, Keluar.

**4. Halaman `/notifications` Customer memakai `ComplaintPublicShell`.**
Resolver layout `resources/js/app.tsx` menerima `page` dan mengembalikan `null` untuk `notifications/index` ketika `page.props.auth.user?.role === 'customer'`; halaman `notifications/index` membungkus isinya dengan `ComplaintPublicShell` ketika peran pengguna Customer, dan tetap polos (dibungkus `AppLayout`) untuk peran lain. `ComplaintPublicShell` sudah memuat lompat ke konten, `LandingNavbar`, dan footer publik; mengganti namanya menjadi lebih umum tidak dilakukan agar diff kecil, nama dipertahankan. Alternatif membuat layout React baru ditolak karena menambah file untuk satu halaman.

**5. Teks keadaan kosong dinetralkan.**
Pesan saat ini "Notifikasi tentang kost Anda akan muncul di sini." hanya cocok untuk Pemilik Kost. Diganti dengan kalimat netral yang berlaku untuk aduan dan aktivitas akun.

**6. Tidak ada perubahan dokumen FR/ERD.**
FR-NTF-01 dan FR-NTF-02 sudah mencakup Customer; perubahan ini menyelaraskan UI dengan FR yang berlaku. Spec `notification/inbox` (Purpose) dan `landing/home` diperbarui lewat delta change ini; versi FR/ERD tidak naik sehingga `logs/` dan `release.md` tidak berubah.

## Risks / Trade-offs

- [Lonceng dan item menu Notifikasi hanya muncul di halaman yang memakai `LandingNavbar` atau header aplikasi] → Sesuai ruang lingkup Customer; halaman tersebut sudah mencakup seluruh permukaan Customer yang ada saat ini.
- [Resolver layout kini bergantung pada peran pengguna di props halaman] → Peran berasal dari props shared Inertia yang selalu ada untuk pengguna masuk; tamu yang membuka `/notifications` sudah dialihkan middleware `auth`.
- [Test frontend tidak ada di suite Pest untuk perilaku DOM] → Verifikasi dilakukan lewat `npm run check`, `npm run types:check`, `npm run build`, dan pemeriksaan manual di halaman landing serta `/notifications` sebagai Customer; kontrak backend tetap diuji Pest.
