# Tasks

## 1. Aset

- [x] 1.1 Konversi `docs/AYGKOS Kost Landing Page/public/images/hero-1..3.png` ke WebP dua lebar (`magick hero-1.png -resize 1440x -quality 82 public/images/landing/hero-1@2x.webp` dan sama untuk 800 px) dan verifikasi dengan `ls -l public/images/landing/`: enam berkas ada, masing-masing di bawah 200 KB.
- [x] 1.2 Hapus `docs/AYGKOS Kost Landing Page/` setelah 1.1 dan verifikasi dengan `git status --short` bahwa tidak ada lagi berkas di bawah folder itu dan bahwa `public/images/landing/` berisi tepat enam berkas.

## 2. Rute dan controller

- [x] 2.1 Tambah `app/Http/Controllers/LandingController.php` dengan kueri agregat pada design.md Keputusan 2, memetakan `id`, `name`, `city`, `type`, `photo_url`, `price_from`, `available_rooms`, lalu render `landing` bersama `kosts` dan `cities`; verifikasi `php artisan route:list --path=/` menampilkan rute `GET /` bernama `home` yang menunjuk controller itu.
- [x] 2.2 Ganti `Route::inertia('/', 'welcome')` dengan `Route::get('/', LandingController::class)->name('home')` dan ubah cabang Customer pada `/dashboard` menjadi `to_route('home')`; verifikasi `php artisan test --filter="customers are redirected"` hijau setelah tes 4.1 diperbarui.
- [x] 2.3 Jalankan `php artisan tinker --execute="echo app(App\\Http\\Controllers\\LandingController::class)(request())->toResponse(request())->getStatusCode();"` dengan basis data kosong dan verifikasi tidak ada galat kueri, hanya status 200.

## 3. Halaman dan komponen

- [x] 3.1 Tambah `resources/js/pages/landing.tsx` dengan `Head`, tautan lompat ke `#konten-utama`, `<header>`/`<nav>`/`<main>`/`<footer>`, hero (judul `text-[30px] leading-[38px] lg:text-[38px] lg:leading-[46px] font-extrabold`), dan footer; verifikasi `npm run types:check` lolos.
- [x] 3.2 Tambah `resources/js/components/landing/landing-navbar.tsx` (tamu: `login()`/`register()`; masuk: `UserInfo` + `LogoutDialog` + menu `dashboard()` khusus Pemilik Kost/Admin; satu tombol pengalih tema lewat `useAppearance()`); verifikasi ketiga keadaan dirender tanpa konsol galat dan `npm run check` lolos.
- [x] 3.3 Tambah `resources/js/components/landing/landing-search-panel.tsx` dengan isian lokasi `disabled`, tiga chip `disabled` + `aria-pressed`, tombol `disabled` + `aria-describedby` menunjuk keterangan "Pencarian kost segera hadir." yang terlihat; verifikasi tidak ada `onSubmit` dan `npm run check` lolos.
- [x] 3.4 Tambah `resources/js/components/landing/landing-kost-card.tsx` (foto `src` dari `photo_url` dengan `alt` isi nama + kota, fallback blok `bg-surface-raised` tanpa teks karangan, harga `tabular-nums`, tipe memakai `border-hairline` tanpa latar chip) dan `landing-latest-section.tsx` (maksimal enam kartu, hanya dirender bila `kosts` tidak kosong) dan `landing-cities.tsx` (hanya dirender bila `cities` tidak kosong); verifikasi `npm run types:check` dan `npm run check` lolos.
- [x] 3.5 Sambungkan tiga bagian di `landing.tsx`, jadikan hero bento tiga foto WebP dengan `srcset`/`width`/`height`, dan render tombol "Cari Sekarang" sebagai anchor `href="#kost-terbaru"` hanya ketika bagian kost terbaru ada; verifikasi `npm run build` lolos dan `grep -c "hero-1.webp" resources/js/pages/landing.tsx` mengembalikan 1.
- [x] 3.6 Ganti cabang `case name === 'welcome'` pada `resources/js/app.tsx` dengan `case name === 'landing'` dan hapus `case name === 'home'`; verifikasi `npm run types:check` lolos dan `grep -n "welcome\|'home'" resources/js/app.tsx` tidak mengembalikan apa pun.

## 4. Tes

- [x] 4.1 Ubah tes sapaan Customer di `tests/Feature/DashboardTest.php` menjadi `assertRedirect(route('home'))` dengan nama tes "customers are redirected to the landing page"; verifikasi `php artisan test --filter="customers are redirected"` hijau.
- [x] 4.2 Tambah `assertInertia(fn (Assert $page) => $page->component('landing'))` pada `tests/Feature/ExampleTest.php`; verifikasi `php artisan test tests/Feature/ExampleTest.php` hijau.
- [x] 4.3 Tambah `tests/Feature/LandingTest.php` memakai `Kost::create()` untuk sembilan perilaku spek (tamu + tiga peran 200 komponen `landing`; `menunggu_verifikasi` tidak tampil; pemilik nonaktif tidak tampil; harga = min tipe `aktif`, kamar = jumlah `available_rooms` tipe `aktif`; tanpa tipe `aktif` dilewati; enam baris terbaru; bagian kosong hilang; kota hanya dari daftar); verifikasi `php artisan test tests/Feature/LandingTest.php` hijau.

## 5. Pembersihan dan integrasi

- [x] 5.1 Hapus `resources/js/pages/welcome.tsx` dan `resources/js/pages/home.tsx`; verifikasi `grep -rn "'welcome'\|'home'" app routes resources/js tests --include=*.php --include=*.tsx --include=*.ts` hanya menyisakan nama rute `home`, bukan nama komponen.
- [x] 5.2 Tambah satu paragraf di `docs/ARCHITECTURE.md` §12 yang mencatat `/` sebagai landing publik dan Customer dialihkan dari `/dashboard`; verifikasi paragraf itu menyebut `LandingController` dan `landing.tsx`.
- [x] 5.3 Jalankan `composer test`, `npm run check`, `npm run types:check`, dan `npm run build`; verifikasi keempatnya hijau tanpa mengubah konfigurasi gate.

## 6. Penyesuaian visual ke ekspor Figma

- [x] 6.1 `LandingController`: tambah `is_new` (`created_at` ≥ `now() - 14 hari`), `facilities` (maks 4: `name` + `icon`, urut nama), dan `cities` berisi `{name, photo_url, kost_count}` dengan `photo_url` = `/images/landing/city-<slug>.webp` bila `file_exists(public_path(...))`, null bila tidak; verifikasi `php artisan test tests/Feature/LandingTest.php` hijau setelah 6.5.
- [x] 6.2 Pisahkan tautan navbar ke `resources/js/components/landing/landing-nav-links.tsx` dan beri `LandingNavbar` prop `showRecommendations`/`showCities` supaya tautan bagian hanya dirender bersama bagiannya; verifikasi `npm run check` lolos.
- [x] 6.3 `landing-kost-card.tsx`: badge "Baru", baris ikon fasilitas lewat `FacilityIcon` + `title`, tipe chip netral, harga "Mulai … / bulan", pil ketersediaan hijau; verifikasi `npm run types:check` lolos.
- [x] 6.4 `landing-latest-section.tsx` → judul "Rekomendasi AYGKOS" + anchor `#rekomendasi` (tanpa tautan "Lihat semua"), grid 4 kolom pada `lg`; `landing-cities.tsx` → kartu foto dengan nama di kiri bawah, tanpa gambar bila `photo_url` null, tanpa tombol panah; verifikasi `npm run check` lolos.
- [x] 6.5 Perbarui `tests/Feature/LandingTest.php` untuk `is_new`, `facilities`, dan bentuk baru `cities` (termasuk `cities.0.kost_count`); verifikasi `php artisan test tests/Feature/LandingTest.php` hijau.
- [x] 6.6 Jalankan `composer test`, `npm run check`, `npm run types:check`, `npm run build`; verifikasi keempatnya hijau.
- [x] 6.7 Set `APP_NAME=AYGKOS` di `.env.example` dan jadikan `Head title` halaman landing `"Kost untuk mahasiswa"` supaya judul dokumen menjadi `"Kost untuk mahasiswa - AYGKOS"` (bukan `"… - Laravel"`); verifikasi lewat `document.title` di peramban.
- [x] 6.8 Rapikan dua temuan audit: sembunyikan kata kunci merek pada `LandingBrand` di bawah 360 px (sebelumnya `scrollWidth` 350 pada layar 320) dan beri `aria-label` pada tautan merek; tambah satu aturan `cursor` dasar untuk semua kontrol di `resources/css/app.css` sehingga `button` non-`disabled` tidak lagi memakai panah bawaan; verifikasi `scrollWidth == clientWidth` pada 320/375/768/1024/1440/1920.
- [x] 6.9 Ganti `cities` dinamis dengan daftar kota tetap (Jakarta, Bandung, Yogyakarta, Bali, Surabaya, Medan, Semarang) di `landing-cities.tsx`, susun sebagai mosaik 5 kolom dengan tiga kartu menjangkau dua baris, hapus `kost_count`, dan arahkan panah kartu ke `#rekomendasi` (disembunyikan saat daftar kost kosong); ganti prop halaman menjadi `cityCount` untuk ringkasan hero dan `LandingNavbar` menjadi `showRecommendations` saja; verifikasi `composer test` dan `npm run build` hijau serta tidak ada luapan pada 390 px.
- [x] 6.10 Kembalikan `LandingController` ke `limit(6)` sesuai Requirement "paling banyak enam kartu kost" — nilai `8` yang tertinggal sebelum sesi ini melanggar spek dan membuat tes urutan gagal; verifikasi `php artisan test tests/Feature/LandingTest.php` hijau.
- [x] 6.11 Jadikan seluruh kartu kota tautan ke `#rekomendasi` dengan umpan balik hover jingga (`--brand-ember`) pada bingkai dan lingkaran panah, ikon `ink`/`canvas` per tema, plus `scale-[1.03]` pada foto; tanpa tautan saat daftar kosong. Verifikasi komputasi warna hover mode terang/gelap serta tidak ada luapan 320–1920 px.

## Workflow follow-up

- Arsipkan change setelah review memenuhi syarat proyek.
- Pastikan `openspec/specs/dashboard/role-home/spec.md` dan `openspec/specs/landing/home/spec.md` hasil arsip sesuai delta.
