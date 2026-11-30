# Design

## Context

Lihat `proposal.md` untuk alasan perubahan. Keadaan yang membentuk rancangan:

- `/` masih `Route::inertia('/', 'welcome')` (`routes/web.php:11`), `/dashboard` memilih komponen dengan ternary `'home' : 'dashboard'` (`routes/web.php:16`), dan `config/fortify.php:76` mengarahkan semua peran ke `/dashboard` setelah masuk.
- `resources/js/app.tsx:15-16` mengembalikan `null` (tanpa layout) untuk `welcome` dan `home`; semua nama lain memakai `AppLayout`.
- Token merek sudah ada di `resources/css/app.css` sebagai `--brand-*` dengan utilitas Tailwind (`bg-canvas`, `bg-surface`, `bg-surface-raised`, `text-ink`, `text-ink-soft`, `border-hairline`, `border-field`, `bg-ember`, `text-ember-ink`, `bg-ember-wash`, `text-danger`), plus `--shadow-floating`, `--radius-*`, dan `--font-brand` (Plus Jakarta Sans dimuat `bunny()` di `vite.config.ts`).
- Skala tipografi `docs/DESIGN.md` §4 (hero 800, judul 700/20-26, harga 700/22 dengan `tnum`, label chip 700/12) terdokumentasi tetapi **belum** berupa kelas CSS. `resources/css/app.css` tidak punya `typo-*`.
- Pilihan tampilan sudah dikelola `resources/js/hooks/use-appearance.tsx` (kunci `appearance` di `localStorage` + cookie, `initializeTheme()` dipanggil `resources/js/app.tsx:45`).
- Model domain sudah lengkap untuk data landing: `Kost` (`status`, `city`, `type`, soft delete, `owner()`, `photos()`, `roomTypes()`), `RoomType` (`price_per_month`, `available_rooms`, `status`), `Photo` (`photo_path`, `is_primary`), `User::is_active`. Tidak ada `KostFactory`, jadi tes membangun data dengan `Kost::create()` seperti `tests/Feature/Admin/FacilityManagementTest.php:24`.

## Goals / Non-Goals

**Goals:**

- Satu halaman landing dengan data nyata, dibangun dari komponen yang sudah ada di proyek.
- Diff sekecil mungkin: satu controller, satu halaman, satu komponen navbar, tiga komponen bagian.
- Panel pencarian tampil final secara visual tanpa menerima masukan yang diabaikan.

**Non-Goals:**

- Tidak menambah kelas tipografi global ke `app.css` (lihat Keputusan 5).
- Tidak membuat `LandingController` generik, service, atau repository untuk satu kueri.
- Tidak menyalin `Icons.tsx`, `MiniMapCard`, `kostData.ts`, maupun scaffold Vite dari ekspor Figma.
- Tidak menyentuh `docs/ERD/erd.md` atau `docs/FunctionalRequirment/functional_requirment.md`.

## Decisions

### 1. `/` dirender `LandingController` invokable; `/dashboard` Customer menjadi redirect

`Route::get('/', LandingController::class)->name('home')` menggantikan `Route::inertia`. Nama rute `home` dipertahankan karena empat tes dan Fortify sudah memakainya (`AuthenticationTest.php:136`, `VerificationNotificationTest.php:19`, `ProfileUpdateTest.php:114`, `ExampleTest.php:4`).

`/dashboard` tetap satu rute bertiga perilaku:

```php
Route::get('dashboard', function (Request $request) {
    $role = $request->user()?->role?->name;

    return $role === 'customer'
        ? to_route('home')
        : Inertia::render('dashboard');
})->name('dashboard');
```

`config/fortify.php` **tidak** diubah: Fortify tetap mengirim semua peran ke `/dashboard`, dan rute itu yang memantulkan Customer ke `/`. Alternatif yang ditolak: mengubah `'home' => '/'` supaya Customer langsung mendarat di `/` — itu akan mengarahkan Pemilik Kost dan Admin juga, dan menghapus titik di mana tes peran bisa membedakan tujuan setelah masuk.

Satu konsekuensi yang perlu ditulis terang: setelah Customer keluar, `LogoutDialog` menuju `route('home')` = `/`, jadi pengguna mendarat di landing sebagai tamu. Itu perilaku yang diinginkan.

### 2. Satu kueri agregat, bukan empat kueri per kartu

`LandingController::__invoke()` menjalankan satu kueri dengan subkueri agregat, lalu memetakan hasilnya:

```php
$kosts = Kost::query()
    ->select('kosts.*')
    ->addSelect([
        'min_price' => RoomType::query()
            ->selectRaw('min(price_per_month)')
            ->whereColumn('room_types.kost_id', 'kosts.id')
            ->where('room_types.status', 'aktif'),
        'available_rooms' => RoomType::query()
            ->selectRaw('coalesce(sum(available_rooms), 0)')
            ->whereColumn('room_types.kost_id', 'kosts.id')
            ->where('room_types.status', 'aktif'),
    ])
    ->where('status', 'disetujui')
    ->whereHas('owner', fn ($q) => $q->where('is_active', true))
    ->whereHas('roomTypes', fn ($q) => $q->where('status', 'aktif'))
    ->with(['photos' => fn ($q) => $q->where('is_primary', true)])
    ->latest()
    ->limit(6)
    ->get();
```

`whereHas('roomTypes', ...)` mewujudkan spek "kost tanpa tipe kamar aktif dilewati"; `min_price` karena itu tidak pernah null untuk baris yang lolos. `latest()` = `created_at desc`, tunjuk urutan "terbaru". `SoftDeletes` pada `Kost` sudah menyaring `deleted_at`; **jangan** menambah `whereNull('deleted_at')` manual.

Foto utama: `$kost->photos->first()?->photo_path`, diubah ke URL dengan `Storage::disk('public')->url()` — sama dengan `Owner/KostController::primaryPhotoUrl()` (`:109-118`). Duplikasi empat baris di dua berkas diterima; menariknya ke model atau helper bersama bukan bagian perubahan ini.

Jumlah kota berbeda dikirim sebagai `cityCount` (`$kosts->pluck('city')->unique()->count()`), dihitung dari koleksi yang sudah diambil, bukan kueri `distinct` kedua: daftar sudah dibatasi enam baris, jadi kueri tambahan hanya membeli konsistensi yang sudah dijamin oleh irisan yang sama. Bagian lokasi populer tidak lagi memakai data ini; daftarnya tetap (Keputusan 10).

### 3. Panel pencarian: tampil, dinonaktifkan, berlabel

Bentuk final dari `Banner.tsx` dipakai, dengan tiga perubahan:

- `<button type="submit" disabled>` + `aria-describedby="pencarian-segera"`; keterangan `id="pencarian-segera"` berbunyi "Pencarian kost segera hadir." selalu terlihat, bukan `sr-only`, supaya pengguna tidak menyimpulkan kerusakan.
- Chip tipe (`putra`/`putri`/`campur`) tetap sinkron dengan `aria-pressed` tetapi `disabled` juga: chip yang bisa ditekan menyiratkan filter aktif.
- `onSubmit` dihapus seluruhnya. Form tanpa tujuan lebih jujur daripada `preventDefault()`.

Alternatif yang ditolak: `action="/kost"` dengan rute stub — membuat halaman yang langsung dibuang di M3.2. Alternatif kedua: panel tidak dirender — hero kehilangan bentuk finalnya, dan change FR-SRC harus mendesain ulang tata letak, bukan sekadar menyambung handler.

### 4. Navbar menyadari status masuk, tanpa layout aplikasi

Landing adalah halaman publik, jadi tidak memakai `AppLayout`. `resources/js/components/landing/landing-navbar.tsx` merakit dari komponen yang sudah ada:

- Tamu: `Link` ke `login()` dan `register()` dari `@/routes` (Wayfinder), bukan `href="#"`.
- Masuk: `DropdownMenu` + `UserInfo` + `LogoutDialog` proyek — pola yang sudah dipakai `nav-user.tsx`. Untuk Pemilik Kost/Admin, tambahkan `DropdownMenuItem` ke `dashboard()`; untuk Customer menu itu tidak dirender (tujuannya halaman yang sama dengan landing).
- Pengalih tema: satu tombol yang memanggil `updateAppearance(resolvedAppearance === 'dark' ? 'light' : 'dark')` dari `useAppearance()`. Tidak memakai `AppearanceToggleTab` karena tombol tiga keadaan berlabel teks terlalu lebar untuk navbar publik, dan tidak ada logika tema baru.

`UserMenuContent` tidak dipakai ulang langsung karena isinya berbahasa Inggris ("Settings", "Log out") dan menautkan `profile.edit`; menyalin isinya ke menu landing berbahasa Indonesia lebih kecil daripada menambah prop terjemahan ke komponen bersama.

### 5. Tipografi ditulis sebagai utilitas Tailwind di komponen, bukan kelas global baru

Skala `docs/DESIGN.md` §4 diterjemahkan langsung di kelas komponen, misalnya judul hero:

```
text-[30px] leading-[38px] font-extrabold tracking-normal lg:text-[38px] lg:leading-[46px]
```

dan harga `text-[22px] leading-[28px] font-bold tabular-nums`.

Alasan tidak menambah `@utility typo-*` ke `resources/css/app.css`: skala itu baru dipakai satu halaman, dan menambah kosakata global untuk satu pemakai adalah abstraksi yang belum terbayar. Bila halaman lain nanti butuh skala yang sama, pemindahan ke `app.css` menjadi refactor kecil yang berdiri sendiri.

Konsekuensi yang harus dijaga saat implementasi: bobot 800 hanya pada hero, dan `tabular-nums` hanya pada harga dan jumlah kamar.

### 6. Hanya foto hero dan foto kota yang dipakai dari ekspor Figma

`docs/AYGKOS-Kost-Landing-Page/` adalah ekspor desain (kode React + aset), bukan aset aplikasi; isinya tidak di-commit dan tidak disalin. Dari asetnya hanya dua kelompok yang dipakai:

- `hero-1..3.png` → `public/images/landing/hero-{1,2,3}.webp` + `@2x` (WebP, 800/1440 px, mutu 82), dipakai lewat `srcset` dengan `width`/`height` eksplisit supaya ruang terpesan dan CLS nol.
- `city-{bali,bandung,jakarta,medan,semarang,surabaya,yogyakarta}.webp` → `public/images/landing/`, **disediakan pemilik proyek**, bukan dibangkitkan agen. Foto `bdg-*`, `bks-*`, `jtn-*` dan foto kost fiktif lain tidak dipakai: foto kartu kost berasal dari `Storage` milik data nyata.

Tidak ada pipeline gambar baru, tidak ada dependensi npm. Folder ekspor tetap di luar repo, tidak dihapus paksa di sini.

### 7. Peta mini diganti kartu statistik nyata

`MiniMapCard.tsx` menggambar marker fiktif dan menulis "Radius 10 km" — klaim data tanpa data. `resources/js/components/map/leaflet-map.tsx` ada, tetapi marker nyata butuh koordinat kost yang lolos filter, yang ukurannya berubah bersama hasil pencarian; menaruhnya di hero membuat peta yang penuh atau kosong tanpa alasan. Bagian peta masuk cakupan M3.2 bersama halaman hasil.

Penggantinya kartu statistik berisi dua angka turunan dari respons yang sama: jumlah kost yang tampil (`kosts.length`) dan jumlah kota berbeda (`cityCount`). Keduanya dapat dihitung ulang dari halaman, jadi tidak ada endpoint atau kueri tambahan. Bento hero tetap tiga foto + tombol "Cari Sekarang" yang menggulir ke bagian rekomendasi (anchor nyata); tombol dan kartu statistik **tidak** dirender ketika daftar kost kosong.

### 10. Penyesuaian visual ke ekspor Figma tanpa data karangan

Tujuan penyesuaian ini adalah bentuk visual Figma, bukan isinya. Aturan yang menyelesaikan benturan keduanya:

- **"Baru"** dihitung dari `kost.created_at` ≤ 14 hari (`LandingController::NEW_FOR_DAYS`). Figma menaruhnya hanya pada satu kartu; di sini ia muncul pada setiap kost yang memang baru, karena itu fakta data, bukan dekorasi.
- **"Lihat semua →"** pada judul "Rekomendasi AYGKOS" tidak dibuat sebagai tautan mati. Belum ada halaman daftar sampai FR-SRC (M3.2), jadi judul tidak membawa tautan sampai tujuan itu ada.
- **Kartu foto "Lokasi Populer"** adalah daftar kota tetap (Jakarta, Bandung, Yogyakarta, Bali, Surabaya, Medan, Semarang), masing-masing dengan aset `public/images/landing/city-<slug>.webp` yang disediakan pemilik proyek. Bagian ini navigasi editorial, jadi tidak bergantung pada kota yang kebetulan dimiliki kost pada daftar terbaru dan tidak menampilkan jumlah kost. Seluruh kartu adalah satu tautan ke anchor `#rekomendasi` (panah hanya penanda visual), dan tautan itu tidak dirender saat daftar kosong, sehingga tidak ada kendali yang menjanjikan halaman kota atau hasil pencarian yang belum dibangun. Umpan balik hover memakai `--brand-ember` pada bingkai dan lingkaran panah (`text-ink dark:text-canvas` di atasnya) plus `scale-[1.03]` pada foto: jingga adalah warna aksi utama menurut `docs/DESIGN.md`, jadi hover menandai kartu sebagai dapat ditekan tanpa memperkenalkan warna baru.
- **Ikon fasilitas** berasal dari `facilities.icon` di basis data (kolom `Facility.icon` sudah berisi `wifi`, `car`, `shield-check`, dst.) dan dirender `resources/js/components/facility-icon.tsx` yang sudah ada. Maksimal empat ikon per kartu; sisa fasilitas tidak dipadatkan menjadi "⋯" agar tidak ada kendali tanpa aksi.
- **Navbar** memakai tautan anchor ke bagian yang benar-benar dirender di halaman itu ("Beranda", "Cari Kost", "Rekomendasi", "Lokasi"); tautan ke rekomendasi tidak dirender ketika daftar kosong, sedangkan tautan lokasi selalu ada karena bagiannya tetap dirender.
- **Tipografi** tetap utilitas Tailwind di komponen (Keputusan 5). Figma memakai `typo-*` global; kelas itu tidak ditambahkan.

Satu sorotan warna per layar dipertahankan: aksen jingga dipakai tombol pencarian hero dan satu tautan bagian, aksen kuning hanya pada badge "Baru", hijau hanya pada pil ketersediaan.

### 8. Tes: perbarui yang ada, tambah satu berkas

- `tests/Feature/DashboardTest.php:24-31` → nama tes menjadi "customers are redirected to the landing page", badan `assertRedirect(route('home'))`. Assertion `auth.user.name` dihapus bersama komponen `home`.
- `tests/Feature/ExampleTest.php` → tambah `assertInertia(fn ($page) => $page->component('landing'))` supaya nama komponen ikut terkunci.
- Berkas baru `tests/Feature/LandingTest.php` memakai `Kost::create()` (tanpa factory) untuk menguji perilaku yang spek tetapkan: tamu dan tiga peran mendapat 200 + komponen `landing`; kost `menunggu_verifikasi` tidak tampil; kost milik pemilik `is_active = false` tidak tampil; harga = minimum tipe kamar `aktif` dan kamar = jumlah `available_rooms` tipe `aktif`; kost tanpa tipe kamar `aktif` tidak tampil; batas enam dan urutan terbaru; bagian kosong tidak dirender ketika tidak ada data; kota populer hanya kota yang ada di daftar.

### 9. Bagian yang butuh keputusan desain ditunda, bukan ditebak

Audit MEDIUM #11 (chip netral `#EDEFF5` = 1,06 : 1 terhadap putih) dan LOW #14-15 tidak diselesaikan di sini. Chip "tipe kost" pada kartu memakai `border-hairline` + `text-ink-soft` tanpa latar chip, sehingga tidak mewarisi kegagalan kontras itu. Perbaikan token chip netral adalah change tersendiri di `ui/design-tokens`.

## Risks / Trade-offs

- **[Customer kini melihat landing, bukan sapaan berisi namanya]** → kehilangan satu-satunya penanda bahwa ia sudah masuk di halaman awal. Mitigasi: navbar landing menampilkan identitas akun lewat `UserInfo`, dan spek navbar sudah menyatakan itu.
- **[Panel pencarian nonaktif bisa dibaca sebagai halaman rusak]** → mitigasi: keterangan tertulis yang selalu terlihat, bukan hanya `title` atau `aria-label`.
- **[Kueri agregat memakai subkueri korelasi dua kali per baris]** → dengan `limit 6` setelah filter, biayanya kecil dan terukur; indeks `room_types(kost_id, status)` sudah ada (`2026_11_24_000006_create_room_types_table.php:28`). Bila landing mulai memperlihatkan lebih banyak kartu, ubah ke `leftJoin` agregat.
- **[Data `disetujui` hari ini kosong di basis data pengembangan]** → bagian kost terbaru tidak tampil sama sekali, jadi halaman tampak hanya hero. Mitigasi: itu perilaku yang spek minta; untuk demo, isi data lewat alur Admin M3.1 atau `db:seed` manual, bukan dengan data karangan di kode.
- **[Menghapus `welcome.tsx` menghapus satu-satunya halaman tanpa layout yang menampilkan tautan masuk/daftar]** → landing menggantikannya dan sudah lebih lengkap; `app.tsx` cukup mengganti `case name === 'welcome'` dengan `case name === 'landing'`.
- **[Aset hero WebP belum ada sebelum konversi dijalankan]** → tugas konversi masuk tasks.md dan diverifikasi dengan `ls -l public/images/landing/`, bukan diasumsikan.

## Migration Plan

1. Konversi dan pindahkan tiga foto hero, hapus folder ekspor.
2. Tambah `LandingController` + rute `/`, ubah `/dashboard` menjadi redirect untuk Customer.
3. Tambah halaman dan komponen landing; perbarui `app.tsx`.
4. Hapus `welcome.tsx` dan `home.tsx` **setelah** langkah 2-3 hijau, dalam commit terpisah agar rollback tidak mengembalikan halaman kosong.
5. Perbarui tes dan jalankan `composer test`.

Rollback: kembalikan `routes/web.php` ke `Route::inertia('/', 'welcome')` dan ternary `home`, lalu kembalikan dua berkas halaman dari riwayat git. Tidak ada migrasi basis data, jadi tidak ada langkah data yang perlu dibatalkan.

## Open Questions

- Warna latar chip tipe kost pada kartu publik: `border-hairline` saja, atau tunggu keputusan `ui/design-tokens` untuk chip netral? Rancangan ini memilih `border-hairline` tanpa latar, dan keputusan token tidak mengubah spek maupun susunan tugas.