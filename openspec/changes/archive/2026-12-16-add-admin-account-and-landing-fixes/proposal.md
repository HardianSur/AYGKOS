# Proposal

## Why

Super Admin belum punya jalan resmi membuat akun Admin dari aplikasi — saat ini akun Admin hanya lahir lewat seeder atau akses database langsung, sehingga menambah admin menuntut akses teknis. Sekaligus landing `/` menyimpan card statistik hero yang angkanya hanya sampel 6 kost terbaru (menyesatkan), kartu kota populer yang hanya menunjuk anchor bukan pencarian, footer tanpa copyright, dan logo Laravel bawaan starter di navbar serta sidebar.

## What Changes

- Super Admin dapat membuat akun Admin baru dari halaman Pengguna (`/admin/users`): tombol "Tambah Admin" membuka formulir dialog (nama, email, kata sandi, konfirmasi kata sandi). Peran akun hasil selalu `admin` — Super Admin tidak dapat membuat Super Admin. Password ValidationRules yang sama dengan registrasi Fortify dipakai, dan akun baru langsung terverifikasi email serta aktif sehingga dapat login segera.
- Admin biasa tidak melihat tombol tersebut dan ditolak server (403) bila mengirim permintaan pembuatan akun.
- **BREAKING** (landing): card ringkasan "Kost tampil / Kota" di hero dihapus beserta prop statistiknya; tidak ada angka sampel yang ditampilkan di hero.
- Kartu kota populer menjadi tautan ke `/kosts?kota=<nama kota>` (filter kota exact-match yang sudah didukung halaman pencarian), selalu aktif termasuk saat daftar rekomendasi kosong. Nama aksesibel kartu menyebut kota dan tujuan pencarian sebenarnya.
- Footer landing menampilkan baris copyright 2026 AYGKOS.
- Logo aplikasi diganti dari logo Laravel menjadi logo rumah pada komponen tunggal `AppLogoIcon`, sehingga navbar landing, sidebar, header aplikasi, dan halaman auth serentak memakai logo yang sama.
- Kartu kost landing tidak diubah: seluruh kartu tetap tautan ke detail tipe kamar termurah.

## Capabilities

### New Capabilities

<!-- Tidak ada capability baru. -->

### Modified Capabilities

- `admin/user-management`: requirement baru "Super Admin membuat akun Admin" — tombol khusus Super Admin, formulir, validasi per kolom, penolakan untuk Admin biasa, peran hasil selalu `admin`, akun langsung terverifikasi dan aktif.
- `landing/home`: requirement "Hero menampilkan ringkasan data nyata" dihapus; requirement kartu kota diubah dari anchor `#rekomendasi` menjadi tautan pencarian `/kosts?kota=...`; skenario copyright ditambahkan pada requirement struktur dokumen; skenario logo rumah ditambahkan pada requirement navbar.

## Impact

- Backend: `UserController@store`, FormRequest pembuatan admin, metode policy baru pada `UserPolicy`, route `POST /admin/users`, prop `can_create_admin` pada daftar pengguna; regenerasi route Wayfinder.
- Frontend: tombol + dialog formulir di `resources/js/pages/admin/users/index.tsx`; `landing-hero.tsx` tanpa `HeroSummary`; `landing-cities.tsx` memakai Wayfinder `kosts.index` dengan query `kota`; footer di `landing.tsx`; path SVG pada `app-logo-icon.tsx`.
- `LandingController`: prop `cityCount` tidak lagi dibutuhkan hero dan dihapus beserta hitungannya; tes yang mengunci perilaku lama (jumlah kota, ringkasan hero, kartu kota anchor) diganti.
- Dokumen: Functional Requirement naik ke **FR V012** — FR-AUT-01 diamendemen (akun Admin kini juga dapat dibuat Super Admin dari halaman Pengguna selain seeder/database) dan FR-ADM-USR-03 ditambahkan. ERD tidak berubah (tidak ada skema baru; `users` dan `roles` yang ada dipakai ulang).
- Tidak ada dependensi baru; password hashing memakai cast `hashed` model yang ada.
