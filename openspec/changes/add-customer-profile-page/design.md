# Design

## Context

Lihat `proposal.md` untuk motivasi. Kondisi saat ini:

- `routes/settings.php` memuat `profile.edit`, `profile.update`, `profile.destroy`, `security.edit`, dan `user-password.update`; semuanya memakai `AppLayout` + `SettingsLayout`.
- `ProfileUpdateRequest`, `PasswordUpdateRequest`, `ProfileDeleteRequest`, `StoreImage`, dan `User::avatar` sudah menangani validasi, konversi WebP, dan pembersihan berkas.
- Halaman Customer (`landing`, `search`, `kosts/*`, `favorites`) memakai shell sendiri: `div.flex.min-h-screen.bg-canvas.font-brand`, `LandingNavbar`, `main.max-w-[1200px]`, footer. Layout `null` dipilih di `resources/js/app.tsx`.
- `EnsureRole` menolak peran lain dengan 403; route Customer lain memakai `auth` + `verified` + `role:customer`.
- Test Settings yang ada memakai `UserFactory` (default peran Customer), jadi akan terpengaruh pengalihan.

## Goals / Non-Goals

**Goals:**

- Satu halaman akun Customer di `/profile` dengan tiga kartu: Profil, Keamanan, Hapus akun.
- Memakai ulang validasi, penyimpanan foto, dan pembersihan akun yang sudah ada.
- Customer tidak lagi memakai `/settings/*`; Pemilik Kost dan Admin tidak berubah.
- Halaman mengikuti bahasa dan pola visual halaman Customer lain.

**Non-Goals:**

- Tidak mengubah skema data, aturan foto, aturan password, atau alur OTP WhatsApp (FR-PRF-03).
- Tidak membangun ulang Appearance untuk Customer; toggle tema sudah ada di `LandingNavbar`.
- Tidak mengekstrak seluruh form Settings menjadi komponen bersama; hanya logika backend yang dibagi.

## Decisions

### 1. Route Customer terpisah, bukan reuse URL Settings

Daftarkan group baru di `routes/web.php`:

```php
Route::middleware(['auth', 'verified', 'role:customer'])
    ->prefix('profile')
    ->name('customer.profile.')
    ->group(function () {
        Route::get('/', [CustomerProfileController::class, 'edit'])->name('edit');
        Route::patch('/', [CustomerProfileController::class, 'update'])->name('update');
        Route::put('password', [CustomerProfileController::class, 'updatePassword'])->name('password.update');
        Route::delete('/', [CustomerProfileController::class, 'destroy'])->name('destroy');
    });
```

`verified` dipakai agar konsisten dengan route Customer lain dan `auth/access-control`; Customer yang baru mengganti email akan diarahkan ke halaman verifikasi sebelum kembali ke `/profile`.

Alternatif yang ditolak: form Customer mengirim ke `/settings/*` lalu mengandalkan `back()`. URL tujuan menjadi tidak konsisten dengan pengalihan `/settings/*`, dan test sulit membedakan konteks.

### 2. Logika simpan profil dipindah ke satu Action

Buat `app/Actions/Profile/UpdateProfile.php` berisi alur yang sekarang ada di `Settings\ProfileController@update`: isi atribut, kosongkan `email_verified_at` bila email berubah, simpan, simpan avatar baru, hapus avatar lama, dan laporkan kegagalan penyimpanan tanpa menghapus avatar lama. Action mengembalikan boolean berhasil/gagal; controller tetap pemilik flash dan redirect.

`Settings\ProfileController@update` dan `Customer\ProfileController@update` sama-sama memanggil action ini. Alternatif yang ditolak: menyalin ±30 baris ke controller kedua (rawan drift) atau membuat controller Customer mewarisi controller Settings (hubungan yang tidak jelas).

Ubah password dan hapus akun tetap ringkas di controller masing-masing; tidak perlu Action baru untuk dua-tiga baris.

### 3. Pengalihan `/settings/*` lewat middleware

Tambah middleware `RedirectCustomerFromSettings` yang mengembalikan `redirect()->route('customer.profile.edit')` bila pengguna berperan Customer, lalu diteruskan ke `$next` untuk peran lain. Pasang pada kedua group di `routes/settings.php`.

Middleware dipilih karena `settings/appearance` memakai `Route::inertia` tanpa controller, jadi pemeriksaan di controller tidak menjangkau semua route. Route `/settings/*` tidak ditandai `role:`, sehingga perilaku 403 pada `auth/access-control` tidak berubah.

### 4. Halaman Customer memakai shell publik

Buat `resources/js/pages/customer/profile.tsx`:

- Shell sama dengan halaman Customer lain, termasuk skip-link, `LandingNavbar`, `main` `max-w-[1200px]`, dan footer.
- Konten dibatasi `max-w-2xl` agar form nyaman dibaca; tiga kartu bertumpuk berjarak `space-y-6`, masing-masing `rounded-lg border border-hairline bg-surface p-6`.
- Kartu Profil: avatar lingkaran `size-20` dengan fallback inisial, input berkas, nama, email, tombol simpan.
- Kartu Keamanan: password saat ini, password baru, konfirmasi, tombol perbarui; `passwordRules` diterima dari server.
- Kartu Hapus akun: teks peringatan dan dialog konfirmasi password, memakai action `destroy` Customer.
- Semua label dan pesan dalam bahasa Indonesia; toast sukses tetap dari controller.

`resources/js/app.tsx` menambahkan `case name.startsWith('customer/profile'): return null;`.

Alternatif yang ditolak: memakai `SettingsLayout` di dalam shell publik (dua navigasi), atau menyalin `DeleteUser` berbahasa Inggris ke halaman Indonesia.

### 5. Navigasi publik menambah tautan Profil hanya untuk Customer

`LandingNavbar` menambahkan item "Profil" (ikon `UserRound`) di `DropdownMenuGroup` bila `user.role === 'customer'`, sebelum item Keluar, menuju route `customer.profile.edit`. Item Dashboard tetap hanya untuk Pemilik Kost/Admin. Halaman Customer lain otomatis ikut karena memakai komponen yang sama.

## Risks / Trade-offs

- **Markup form terduplikasi antara Settings dan Customer** → validasi dan penyimpanan tetap satu sumber di FormRequest/Action; ekstraksi komponen bersama ditunda sampai ada halaman ketiga yang membutuhkannya.
- **Middleware pengalihan menangkap request non-GET Customer ke `/settings/*`** → form Customer tidak lagi menunjuk ke sana, jadi tidak ada alur yang rusak; bookmark lama tetap dialihkan.
- **Customer yang mengganti email langsung kehilangan akses `/profile` sampai verifikasi** → konsisten dengan `auth/access-control` dan alur verifikasi email yang ada.
- **Test Settings lama memakai akun Customer** → test tersebut harus memakai akun Pemilik Kost/Admin atau pindah ke route Customer; ini bagian dari task, bukan regresi tersembunyi.
- **Dua halaman profil tampil berbeda untuk peran berbeda** → disengaja: Settings tetap untuk area aplikasi Pemilik Kost/Admin, `/profile` untuk Customer.

## Migration Plan

Tidak ada migrasi data. Deploy bersama route, middleware, halaman, dan navigasi. Rollback cukup menghapus route/middleware dan mengembalikan tautan Settings; tidak ada data yang berubah.

## Open Questions

Tidak ada.
