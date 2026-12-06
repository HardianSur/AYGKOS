# Design

## Context

Lihat `proposal.md` untuk motivasi. Kondisi yang membentuk pendekatan ini:

- `complaints` dan `complaint_attachments` sudah ada, termasuk index `(status, category)`, model, relasi, dan `PrivateFileUrl`. Tidak ada perubahan skema.
- Pola yang sudah dipakai: route middleware peran, Policy sebagai pemeriksaan terakhir, Form Request untuk validasi, Action untuk transaksi, Inertia untuk halaman, Wayfinder untuk URL.
- `ReviewsKost` menulis notifikasi di dalam transaksi keputusan. Pola yang sama dipakai untuk tanggapan aduan.
- `Kost::scopeTampilPublik()` mensyaratkan tipe kamar aktif dan kamar tersedia, sehingga tidak boleh dipakai sebagai daftar kost yang dapat dilaporkan. Aduan harus tetap bisa menyebut kost yang penuh.
- `resources/js/app.tsx` menentukan layout dari nama halaman. Customer memakai layout publik, sedangkan Pemilik Kost dan Admin memakai `AppLayout`.
- `add-admin-dashboard` masih berjalan dan sengaja belum menautkan chart aduan.

## Goals / Non-Goals

**Goals:**

- Satu alur aduan yang dipakai Customer dan Pemilik Kost tanpa menduplikasi controller atau Action.
- Lampiran privat yang konsisten dengan dokumen izin kost.
- Tanggapan Admin dan notifikasi pengadu tidak pernah terpisah.
- Filter Admin dapat ditautkan dari dashboard nanti tanpa mengubah route.

**Non-Goals:**

- Migration, kolom baru, atau indeks baru.
- Tautan chart dashboard Admin; itu milik `add-admin-dashboard`.
- Riwayat banyak tanggapan; skema hanya menyediakan satu `admin_response`.
- Pencarian penuh katalog pada pemilih kost; cukup pencarian nama/kota dengan batas hasil.

## Decisions

### Satu controller pengguna, dua pembungkus halaman

`App\Http\Controllers\ComplaintController` melayani `/complaints` untuk Customer dan Pemilik Kost. Controller memilih nama halaman menurut peran:

```text
customer -> customer/complaints/*
pemilik_kost -> owner/complaints/*
```

Isi halaman ditaruh di `resources/js/components/complaints/` sebagai komponen bersama; pembungkus Customer menambahkan `LandingNavbar`, sedangkan pembungkus Owner memakai `AppLayout` dari resolver. `app.tsx` memetakan `customer/complaints/*` ke `null`.

Alternatif yang ditolak: dua controller dan dua Action. Duplikasi tidak sepadan karena aturan, policy, dan query sama.

Alternatif yang ditolak: satu halaman `complaints/*` dengan `AppLayout` untuk semua peran. Customer akan kehilangan konteks publik, dan memilih layout dari dalam halaman melanggar pola resolver yang ada.

### Policy menegakkan kepemilikan, route menegakkan peran

`ComplaintPolicy` menyediakan:

```text
create, viewAny          Customer/Pemilik Kost aktif + terverifikasi
view                     pemilik aduan atau Admin
viewAnyAsAdmin,
viewAsAdmin, respondAsAdmin   Admin aktif
```

Route memakai `auth, verified, role:customer,pemilik_kost` untuk sisi pengguna dan `role:admin` untuk sisi Admin. Policy tetap dipanggil di controller sebagai pemeriksaan terakhir.

### Validasi aduan di StoreComplaintRequest

Aturan pokok:

```text
category      required, in:laporan_kost,laporan_pengguna,kendala_sistem,lainnya
title         required, string, max:255
description   required, string, max:5000
kost_id       required_if:category,laporan_kost; nullable; exists pada katalog
attachments   nullable, array, max:3
attachments.* file, mimes:jpg,jpeg,png,pdf, max:5120
```

Controller mengosongkan `kost_id` untuk kategori selain `laporan_kost`, dan Action mengabaikan `user_id` serta `status` dari klien. `ComplaintAttachmentUploadRequest` yang sudah ada diubah dari `required` menjadi `nullable` agar aturannya tidak menyesatkan; aturan aduan tetap ditulis di `StoreComplaintRequest`, tanpa abstraksi baru.

### Pemilih kost memakai pencarian ringan

Katalog demo berisi ratusan kost, jadi `<select>` biasa tidak dipakai. Endpoint `GET /complaints/kosts?q=` mengembalikan maksimal 10 kost `{id, name, city}` dari query:

```text
status = disetujui
owner.is_active = true
name atau city mengandung q
```

Tidak mensyaratkan kamar tersedia. Query `q` minimal dua karakter dan hasil kosong bila lebih pendek. Temuan ini juga memisahkan scope baru `Kost::scopeTampilKatalog()` (disetujui + pemilik aktif) dari `scopeTampilPublik()` (tambahan ketersediaan kamar), sehingga definisi publik tidak diduplikasi.

### Lampiran disimpan privat dan dibersihkan saat gagal

`SubmitComplaint` menerima data tervalidasi dan daftar `UploadedFile`:

```text
DB::transaction
  create complaint (status baru, user_id dari sesi)
  untuk setiap berkas: store ke disk local pada complaints/{complaint.id}/
  create complaint_attachments (file_path, original_name)
  bila ada Throwable: hapus path yang sudah tertulis lalu rethrow
```

Tautan memakai `PrivateFileUrl::for($path)` dengan masa berlaku 10 menit. Tidak ada akses disk publik untuk lampiran.

### Tanggapan Admin dan notifikasi dalam satu Action

`RespondToComplaint` melakukan semuanya di satu transaksi:

```text
update status, admin_response, handled_by, responded_at
create notifications:
  user_id        = pengadu
  type           = aduan_diperbarui
  message        = judul aduan + label status baru
  reference_type = complaint
  reference_id   = complaint.id
  read_at        = null
```

Status bebas berpindah di antara `baru`, `diproses`, dan `selesai`; tidak ada state machine yang dipaksakan karena FR hanya meminta Admin mengubah status. Tanggapan wajib diisi, dan tanggapan baru menggantikan yang lama.

### Filter Admin dinormalisasi di controller

`Admin\ComplaintController@index` membaca `status` dan `category` dari query, membuang nilai yang tidak dikenal, lalu menerapkan keduanya bersamaan. Pola ini sama dengan `Admin\KostController`, sehingga tidak perlu Form Request daftar yang justru menolak URL lama. Paginasi memakai `withQueryString()` agar filter bertahan.

### Notifikasi aduan diarahkan ke detail aduan

`NotificationController@read` memakai percabangan tipe rujukan:

```text
kost      -> owner.kosts.index
complaint -> complaints.show
lainnya   -> notifications.index
```

Hanya pengadu yang menerima notifikasi aduan, jadi tujuan itu selalu miliknya. Admin tidak menerima notifikasi aduan.

## Risks / Trade-offs

- [Dua pembungkus halaman menambah berkas] -> Isi tetap satu komponen bersama; pembungkus hanya layout dan props.
- [Pencarian kost menambah endpoint] -> Hasil dibatasi 10 baris dan query minimal dua karakter; tanpa endpoint, pemilih kost tidak dapat dipakai pada data demo.
- [Satu `admin_response` menimpa tanggapan lama] -> Diterima sesuai skema dan FR; riwayat percakapan bukan scope.
- [Menghapus berkas saat transaksi gagal bergantung pada `Throwable` yang tertangkap] -> Bungkus seluruh penulisan dalam `try/catch`, catat kegagalan hapus ke log, lalu rethrow.
- [Dashboard Admin belum ada tautan aduan] -> Route daftar sudah menerima `status` dan `category`; tautan ditambahkan saat change dashboard selesai.
- [Konflik berkas dengan `add-customer-profile-page` dan `add-admin-dashboard`] -> Keduanya menyentuh `landing-navbar.tsx`, `app.tsx`, atau dashboard; urutan merge perlu dijaga.
- [Notifikasi bertipe `complaint` untuk aduan yang tidak ada] -> Aduan tidak pernah dihapus, sehingga referensi selalu valid.

## Migration Plan

Tidak ada migration basis data. Urutan rilis: scope dan policy, request, Action, route, controller, halaman, navigasi, notifikasi, test. Rollback cukup menghapus route dan halaman baru; baris `complaints` yang sudah ada tetap tidak mengganggu fitur lain.

## Open Questions

Tidak ada.