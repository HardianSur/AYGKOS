# Proposal

## Why

Admin belum punya halaman untuk menonaktifkan akun (FR-ADM-USR-01), dan belum ada peran yang boleh menindak akun Admin lain, sehingga satu-satunya cara menonaktifkan Admin adalah langsung di basis data. Data demo juga belum memuat Customer maupun favorit yang tipe kamarnya berubah status, jadi daftar favorit dan halaman pengguna tidak bisa diuji dengan kondisi nyata.

## What Changes

- Tambah peran `super_admin` yang mewarisi seluruh kewenangan `admin` (verifikasi kost, penangguhan, master data) dan satu kewenangan tambahan: menonaktifkan akun Admin.
- **BREAKING** `roles` tidak lagi tepat tiga baris. `super_admin` masuk sebagai peran keempat yang dibuat seeder.
- Tambah halaman `/admin/users`: daftar pengguna dengan filter peran dan status, pencarian nama/email, pagination server-side, serta satu tombol aktif/nonaktif per baris.
- Aturan aksi: Admin hanya boleh mengubah status Customer dan Pemilik Kost; Super Admin boleh mengubah status Admin juga; tidak ada yang boleh menonaktifkan akunnya sendiri; Super Admin tidak dapat menonaktifkan Super Admin mana pun.
- Nonaktifkan akun tetap menyimpan barisnya, menolak login berikutnya, dan menyembunyikan seluruh kost milik Pemilik Kost nonaktif dari tampilan publik.
- Perluas `DemoDataSeeder`: 1 super admin, 10 admin, 1000 customer, 300 pemilik kost, 250 kost, 400 tipe kamar, beberapa akun nonaktif, dan lima customer dengan favorit yang mencakup semua status ketersediaan.
- Perbarui FR: `FR-ADM-USR-01` tetap, tambah `FR-ADM-USR-02` untuk kewenangan Super Admin. Dokumen FR naik ke V006.

## Capabilities

### New Capabilities

- `admin/user-management`: daftar pengguna dengan filter, pencarian, dan pagination; aksi aktif/nonaktif per baris; matriks kewenangan Admin dan Super Admin beserta larangan menonaktifkan diri sendiri.

### Modified Capabilities

- `domain/identity-accounts`: jumlah peran tetap berubah dari tiga menjadi empat dengan tambahan `super_admin`.

## Impact

- Basis data: satu baris baru pada `roles`; tidak ada perubahan kolom atau migrasi baru.
- Backend: `RoleSeeder`, `EnsureRole` (tidak berubah, sudah variadic), `routes/web.php` (route dashboard dan grup `role:admin`), `KostPolicy`, controller dan Form Request baru, `UserPolicy`, helper peran pada `App\Models\User`.
- Frontend: `app-sidebar.tsx`, `landing-navbar.tsx`, halaman `pages/admin/users/index.tsx` beserta komponen tabel, filter bar, dialog konfirmasi, dan pagination.
- Seeder: `Database/Seeders/RoleSeeder.php`, `DemoDataSeeder.php`, `DemoData/KostTemplate.php`.
- Dokumen: `docs/FunctionalRequirment/functional_requirment.md` ke **V006**, `docs/FunctionalRequirment/logs/V005-functional_requirment.md`, `docs/FunctionalRequirment/release.md`, `docs/ROADMAP.md` M4.3, `docs/ARCHITECTURE.md`.
- Tes: kasus baru untuk akses Super Admin ke route Admin, matriks toggle, penolakan diri sendiri, dan daftar pengguna; helper tes yang membuat akun per peran perlu menerima `super_admin`.
