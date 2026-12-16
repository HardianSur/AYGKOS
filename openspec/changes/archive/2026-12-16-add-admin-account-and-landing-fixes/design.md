# Design

## Context

Lihat proposal.md untuk motivasi. Kondisi kode yang membentuk pendekatan: halaman Pengguna (`resources/js/pages/admin/users/index.tsx`) sudah punya pola dialog konfirmasi (`ToggleStatusDialog`) dan toast flash; `UserController` hanya punya `index` dan `updateStatus`; pembuatan pengguna saat ini hanya lewat registrasi Fortify yang menolak peran admin (`CreateNewUser`). Pencarian kost sudah menerima parameter `kota` exact-match beserta chip filter dan pagination-nya. Logo aplikasi adalah satu komponen `AppLogoIcon` yang dipakai navbar landing, `AppLogo` (sidebar/header), dan layout auth.

## Goals / Non-Goals

**Goals:**

- Super Admin membuat akun `admin` dari halaman Pengguna lewat dialog, tanpa halaman baru dan tanpa perubahan skema.
- Landing kehilangan card statistik hero, kartu kota menaut ke pencarian kota, footer ber-copyright 2026, logo menjadi rumah di semua permukaan.
- FR naik ke V012 dalam change yang sama.

**Non-Goals:**

- Pembuatan Super Admin, undangan/reset kata sandi lewat email, atau pengiriman email verifikasi untuk akun admin baru.
- Perubahan kartu kost landing (tetap tautan utuh ke detail) dan perubahan backend pencarian.
- Statistik pengganti di hero, testimoni, atau klaim jumlah apa pun.

## Decisions

### 1. Pembuatan admin lewat FormRequest + policy baru, peran dikunci di server

Route `POST /admin/users` (`admin.users.store`) masuk grup yang sudah ada (`auth`, `verified`, `role:admin,super_admin`). `StoreAdminRequest` memvalidasi nama, email (format + unik), kata sandi dan konfirmasinya, memakai trait aturan kata sandi yang sama dengan registrasi (`App\Concerns\PasswordValidationRules`) agar kekuatan kata sandi tidak menyimpang. `UserPolicy::createAdmin` mengizinkan hanya aktor aktif ber-peran `super_admin`; controller memanggilnya lewat `Gate::authorize` seperti `updateStatus`.

Peran hasil dikunci server: formulir tidak mengirim field peran, dan controller mengambil `role_id` dari baris `admin` — nilai peran tambahan dari klien tidak pernah dibaca. Alternatif field peran pilihan-ditolak-atau-diabaikan tidak dipakai karena permukaan serangan lebih kecil tanpa field.

Akun dibuat dengan `email_verified_at` terisi saat itu juga dan aktif, mengikuti pola seeder demo; tidak ada email verifikasi, OTP, atau notifikasi. Password disimpan lewat cast `hashed` model (tidak ada hashing manual). Berhasil: redirect balik dengan toast flash pola `updateStatus`.

### 2. UI dialog di halaman Pengguna, gerbang tombol dari policy

Tombol "Tambah Admin" di header halaman hanya dirender bila prop `can_create_admin` (dari `Gate::forUser($actor)->allows('createAdmin', User::class)` di `index`, pola yang sama dengan `can_toggle` per baris) bernilai benar. Dialog mengikuti `ToggleStatusDialog`: `useForm` Inertia, galat per kolom, tombol submit nonaktif selama processing, form direset dan dialog tertutup saat sukses. Halaman create terpisah ditolak: permintaan user menempatkan tombol di Manage User, dan dialog menjaga konteks daftar (baris baru muncul teratas karena urutan `latest()`).

### 3. Hero: hapus `HeroSummary`, foto ketiga naik

Fungsi `HeroSummary` dan pemakaiannya dihapus. Foto ketiga berpindah ke kolom pertama di bawah foto utama; kolom kedua berisi foto kedua dan tombol "Cari Sekarang" yang sudah ada (tetap hanya tampil bila ada kost). Tinggi foto disesuaikan agar kolom desktop seimbang dan tumpukan mobile tetap masuk akal — detail tinggi adalah keputusan visual implementasi, diverifikasi dari screenshot desktop dan mobile. Prop `cityCount` dihapus dari props landing dan `LandingController`; `kostCount` tetap ada karena CTA hero masih memakainya. Alternatif kartu kepercayaan/statistik DB penuh ditolak karena user memilih penghapusan.

### 4. Kartu kota: tautan Wayfinder ke pencarian berkota

`LandingCities` kehilangan prop `hasRecommendations`; setiap kartu selalu satu tautan Inertia ke `index.url({ query: { kota: name } })` dari `@/routes/kosts` — pola yang sama dengan tautan kota di halaman detail kost. Kelas hover, panah, dan nama aksesibel dipertahankan/disesuaikan menjadi menyebut pencarian kota. Tidak ada perubahan backend: exact-match `kota`, chip filter aktif, dan pagination sudah bekerja di halaman pencarian.

### 5. Footer copyright statis 2026

Satu baris teks copyright 2026 AYGKOS ditambahkan pada footer landing yang sudah ada. Tahun ditulis statis sesuai permintaan; tidak ada footer aplikasi lain yang disentuh. Alternatif tahun dinamis dari `Date` ditolak demi kesederhanaan dan kesesuaian bunyi permintaan.

### 6. Logo rumah: ganti path di komponen tunggal

Path SVG Laravel pada `app-logo-icon.tsx` diganti path rumah filled dalam viewBox yang sama, sehingga kontrak props (`className`, `fill-current`) semua pemakai tidak berubah: tile brand landing, tile sidebar `AppLogo`, dan layout auth ikut serentak. Alternatif Lucide `House` ditolak karena gaya stroke-nya tidak cocok dengan tile filled yang ada dan API props-nya berbeda.

### 7. Dokumentasi FR V012 dalam change yang sama

Versi V011 dipensiunkan ke `docs/FunctionalRequirment/logs/V011-functional_requirment.md` dengan stempel `Dipensiunkan` terisi, berkas utama menjadi V012: FR-AUT-01 diamendemen (akun Admin dibuat Super Admin dari halaman Pengguna selain seeder/database — registrasi mandiri tetap ditolak) dan baris FR-ADM-USR-03 ditambahkan. Baris baru dicatat di `release.md`. ERD tidak berubah.

## Risks / Trade-offs

- [Super Admin mengetahui kata sandi admin baru] → Risiko diterima dari pilihan A user; hanya Super Admin yang dapat membuat, dan tidak ada pencatatan audit di luar flash toast. Perubahan kata sandi paksa tidak dibuat (di luar scope).
- [Email salah ketik membuat akun admin tak terjangkau] → Validasi format + unik menekan, tetapi typo pada domain tetap lolos; tidak ada UI ubah email admin dalam scope ini.
- [Exact-match kota: "Bali" tidak match city Denpasar/Badung] → Halaman pencarian menampilkan keadaan kosong tanpa galat; diterima karena backend kota memang exact-match dan scope user menyetujui tautan kota.
- [Grid hero timpang setelah card dihapus] → Mitigasi tugas verifikasi visual desktop + mobile sebelum selesai.
- [Helper Wayfinder untuk route baru belum tergenerate] → Tugas implementasi menjalankan `wayfinder:generate` sebelum build frontend; file hasil generate gitignored dan tidak diedit manual.
- [Mode antislop AFTER terpilih untuk sesi ini] → Pada fase implementasi, audit AFTER dijalankan setelah pekerjaan selesai dan temuan dipilih user sebelum perbaikan — dimodelkan sebagai tugas terakhir di tasks.md, bukan gerbang di tengah jalan.
