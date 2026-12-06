# Design

## Context

Lihat `proposal.md` untuk alasan perubahan. Keadaan sekarang yang membentuk rancangan:

- `EnsureRole` sudah menerima daftar peran (`string ...$roles`), jadi route tidak perlu middleware baru.
- `HandleInertiaRequests` membagikan `auth.user.role` sebagai nama teks.
- Penolakan login akun nonaktif sudah ada di `FortifyServiceProvider`, dan `Kost::scopeVisible` sudah menyaring kost milik pemilik nonaktif. Keduanya tidak perlu diubah.
- Pola tabel admin, filter bar, dan pagination server-side sudah ada pada Verifikasi Kost dan Master Peraturan.
- `favorites` memakai unique `(user_id, room_type_id)` dan cascade saat user dihapus, sehingga purge seeder cukup menghapus akun demo.

## Goals / Non-Goals

**Goals:**

- Satu definisi "boleh bertindak sebagai Admin" yang dipakai route, policy, sidebar, dan navbar.
- Toggle status akun yang hasilnya terlihat langsung tanpa memuat ulang penuh.
- Data demo yang bisa memperlihatkan setiap status ketersediaan favorit tanpa menyentuh data non-demo.

**Non-Goals:**

- Tidak mengakhiri sesi pengguna yang sudah masuk saat akunnya dinonaktifkan. Yang dibatasi adalah login berikutnya, sesuai exit criteria ROADMAP.
- Tidak menambah pembuatan, penghapusan, perubahan peran, atau reset password akun dari halaman pengguna.
- Tidak memakai library tabel baru.
- Tidak ada migrasi baru: peran adalah baris data, bukan kolom.

## Decisions

**1. Super Admin adalah Admin plus satu izin, bukan peran paralel.**
Tambahkan `User::isAdmin()` (admin atau super_admin) dan `User::isSuperAdmin()`. Semua perbandingan `role === 'admin'` diganti helper ini.

Alternatif: policy terpisah untuk super admin. Ditolak karena menggandakan setiap aturan yang sudah ada dan membuka celah fitur yang hanya berlaku di satu peran.

**2. Route admin memakai `role:admin,super_admin`.**
`EnsureRole` sudah variadic. Route `/dashboard` pada `routes/web.php` juga menambah `super_admin`, karena `match` yang sekarang akan menjatuhkannya ke `abort(403)`.

**3. Satu endpoint toggle.**
`PUT /admin/users/{user}/status` dengan `is_active` boolean, divalidasi `UpdateUserStatusRequest`. Alternatif: `POST .../deactivate` dan `POST .../activate` terpisah. Ditolak karena menggandakan route, policy, dan tes untuk satu variabel boolean.

**4. Kewenangan ditegakkan di `UserPolicy@updateStatus`, bukan hanya di UI.**
Matriks:

```
aktor          customer/owner   admin   super_admin
admin                 ya         tidak      tidak
super_admin           ya          ya        tidak
```

Dua guard tambahan: akun sendiri selalu ditolak, dan tidak ada yang boleh mengubah status Super Admin. Menolak perubahan pada semua Super Admin dipilih daripada menghitung "Super Admin aktif terakhir", karena satu aturan tanpa query tambahan dan tanpa balapan antar permintaan.

Alternatif: constraint basis data. Ditolak karena aturannya bergantung peran aktor, yang tidak bisa dinyatakan sebagai constraint sederhana.

**5. Daftar pengguna memakai pola tabel yang sudah ada.**
`UserController@index` memakai `paginate()`, query `role`, `status`, `q`, dan mengirim `filters`. Frontend memakai `<table>` native dengan `overflow-x-auto`, form filter yang memanggil `router.get(..., { preserveState: true, replace: true })`, dan komponen pagination yang sudah ada. Tidak ada DataTables atau TanStack Table karena seluruh pemotongan dan penyaringan sudah dilakukan server.

**6. Efek nonaktif tidak diduplikasi.**
Login ditolak oleh `FortifyServiceProvider` yang sudah ada, kost hilang lewat `Kost::scopeVisible` yang sudah ada, dan baris akun tidak dihapus. Rancangan ini hanya mengubah `is_active`.

**7. Seeder demo ditulis ulang sebagian, bukan diganti.**
Angka volume dipusatkan di `KostTemplate`, dan seluruh baris berat tetap disisipkan batch lewat `DB::table()`. Seeder membuat satu hash password untuk semua akun demo. `purge()` diubah agar mengambil seluruh pengguna berdomain `@demo.aygkos.test`, bukan hanya pemilik kost.

Favorit edge case ditulis langsung ke tabel `favorites` agar bisa merepresentasikan favorit yang dulu valid lalu kondisinya berubah; menulis lewat endpoint favorit justru akan menolak baris tersebut.

Distribusi volume:

```
owner 300, kost 250 (owner 0..249 satu kost, 50 owner tanpa kost)
tipe kamar 400 = 150 kost x 2 + 100 kost x 1
status kost: disetujui 220, menunggu 12, nonaktif 8, ditolak 6, ditangguhkan 4
kota: 70 / 55 / 35 / 30 / 25 / 15 / 10 / 6 / 4
owner nonaktif 10 (indeks 240..249), customer nonaktif 20, admin nonaktif 1
kost soft-deleted 3, tipe kamar nonaktif 30
```

Tipe kamar 400 dipilih sesuai permintaan; konsekuensinya 100 kost hanya punya satu tipe. Kalau keragaman tipe lebih penting, angka bisa dinaikkan ke 450 tanpa mengubah struktur seeder.

**8. Label peran dipusatkan di satu peta pada sisi frontend.**
Nilai di basis data tetap `snake_case`; tampilan memakai `Customer`, `Pemilik Kost`, `Admin`, `Super Admin`. Tidak perlu enum PHP baru karena daftar peran hidup di tabel `roles`, bukan di kode.

## Risks / Trade-offs

- Perbandingan `role === 'admin'` yang terlewat membuat Super Admin kehilangan fitur tanpa galat. Mitigasi: daftar titik yang sudah diinventarisasi di proposal, ditambah tes yang membuka setiap route admin sebagai Super Admin.
- Menolak perubahan status semua Super Admin berarti pencabutan Super Admin hanya bisa lewat basis data atau operasi langsung. Ini disengaja; upgrade path-nya adalah aturan "minimal satu Super Admin aktif" bila kelak dibutuhkan.
- Sesi aktif milik akun yang baru dinonaktifkan tetap berjalan sampai logout. Sesuai exit criteria ROADMAP, bukan cacat; dicatat sebagai non-goal.
- 100 kost bertipe tunggal membuat halaman detail sebagian kost lebih tipis. Dapat dinaikkan ke 450 tipe kamar tanpa perubahan struktur.
- Spec `identity-accounts` berubah breaking. Tes atau dokumen lain yang mengasumsikan tiga peran harus ikut diperiksa; daftar periksa ada di tasks.
- Seeder 1.311 akun bisa lambat bila memakai factory per baris. Mitigasi: batch insert dengan satu hash password.

## Migration Plan

1. Jalankan `RoleSeeder` agar baris `super_admin` ada sebelum kode yang menyebutnya dirilis.
2. Rilis route, policy, dan helper peran bersamaan; tidak ada migrasi basis data.
3. Jalankan ulang `DemoDataSeeder` untuk mengganti volume demo lama. Purge menghapus hanya akun berdomain demo, lalu mengisi ulang.
4. Rollback: hapus route dan halaman pengguna, kembalikan spec ke tiga peran, dan biarkan baris `super_admin` menganggur. Tidak ada data pengguna asli yang tersentuh.

## Open Questions

Tidak ada yang memengaruhi spec atau urutan tugas.
