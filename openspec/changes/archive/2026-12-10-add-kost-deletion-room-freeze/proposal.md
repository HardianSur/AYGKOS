# Proposal

## Why

FR-KOS-05 sudah membekukan kost selama permintaan hapus menunggu keputusan Admin, tetapi tipe kamarnya masih dapat diubah, diaktifkan, dinonaktifkan, atau dihapus. Pemilik Kost dapat mengubah kamar yang sedang menunggu dihapus, sementara Admin memutuskan berdasarkan data yang sudah berubah. Tipe kamar juga masih berstatus `aktif` sehingga kost yang menunggu hapus tetap dapat muncul di katalog publik dan dihitung sebagai kamar tersedia.

## What Changes

- Saat permintaan hapus kost dicatat, seluruh tipe kamar kost tersebut berubah menjadi `ditangguhkan` dalam transaksi yang sama dengan penulisan `deletion_requested_at`.
- Status sebelumnya setiap tipe kamar disimpan pada kolom nullable baru `room_types.status_before_freeze`, sehingga pembatalan atau penolakan permintaan dapat mengembalikan `aktif` tetap `aktif` dan `nonaktif` tetap `nonaktif`.
- Pembatalan oleh Pemilik Kost dan penolakan oleh Admin mengembalikan seluruh tipe kamar ke status sebelumnya lalu mengosongkan `status_before_freeze`, dalam transaksi yang sama dengan penghapusan penanda permintaan. Persetujuan Admin tetap menghapus kost beserta seluruh tipe kamarnya.
- Selama permintaan hapus menunggu, pembuatan, perubahan, penghapusan, dan perubahan status tipe kamar ditolak oleh backend; halaman daftar tipe kamar tetap dapat dibuka untuk dilihat.
- Dialog konfirmasi "Ajukan hapus" pada daftar kost menyebutkan bahwa semua tipe kamar akan berstatus `ditangguhkan` sampai permintaan diputuskan.
- Halaman tipe kamar menampilkan keadaan beku dan menyembunyikan kendali tambah, ubah, hapus, serta aktif/nonaktif selama permintaan menunggu.
- Tipe kamar `ditangguhkan` tidak tampil di landing, pencarian, detail publik, maupun dihitung sebagai kamar tersedia; favorit yang menunjuk tipe kamar tersebut tampil sebagai `tidak tersedia` tanpa menghapus baris favorit.
- Memperbarui `docs/ERD/erd.md` ke **ERD V012** (kolom `room_types.status_before_freeze`, enumerasi status tipe kamar `ditangguhkan`) dan `docs/FunctionalRequirment/functional_requirment.md` ke **FR V009** (FR-KOS-05 dan FR-KOS-07).

Di luar scope: mengubah tipe kamar saat beku, pencabutan status `ditangguhkan` tipe kamar oleh Admin, riwayat audit, notifikasi baru, dan perubahan alur persetujuan Admin.

## Capabilities

### New Capabilities

Tidak ada.

### Modified Capabilities

- `owner/kost-management`: pembekuan kost saat permintaan hapus menunggu ikut membekukan tipe kamar, dan pembatalan mengembalikan status semula.
- `owner/room-type-management`: status `ditangguhkan` dan larangan seluruh pengelolaan tipe kamar selama pembekuan, dengan daftar tetap dapat dilihat.
- `admin/kost-deletion-review`: penolakan permintaan hapus mengembalikan status tipe kamar, sedangkan persetujuan tetap menghapus seluruhnya.
- `domain/kost-catalog`: status tipe kamar bertambah `ditangguhkan` dan baris menyimpan status sebelum beku; tipe kamar tidak aktif tidak tampil publik.
- `customer/favorites`: tipe kamar `ditangguhkan` dihitung `tidak tersedia` dan baris favorit tetap tersimpan.

## Impact

- `database/migrations/`: satu migrasi baru untuk `room_types.status_before_freeze`.
- `app/Models/RoomType.php`: kolom baru pada fillable dan docblock.
- `app/Actions/Kost/`: `RequestKostDeletion`, `CancelKostDeletion`, dan `RejectKostDeletion` memanggil pembekuan/pengembalian tipe kamar; dua Action kecil untuk membekukan dan mengembalikan.
- `app/Actions/RoomType/`: keempat Action mutasi menolak tipe kamar pada kost beku.
- `app/Policies/RoomTypePolicy.php`: kemampuan mutasi ditolak saat `deletion_requested_at` terisi; `viewAny` tetap terbuka.
- `app/Http/Controllers/Owner/RoomTypeController.php`: mengirim penanda beku dan status `ditangguhkan` ke halaman.
- `resources/js/pages/owner/kosts/index.tsx`, `resources/js/pages/owner/kosts/types/index.tsx`, dan komponen tipe kamar: dialog konfirmasi, keadaan beku, dan kendali yang disembunyikan.
- `tests/Feature/Owner/RoomTypeDeletionFreezeTest.php`, `tests/Feature/Owner/KostLifecycleActionTest.php`, `tests/Feature/Admin/KostDeletionTest.php`.
- `docs/ERD/erd.md` (ERD V012), `docs/ERD/logs/V011-erd.md`, `docs/ERD/release.md`.
- `docs/FunctionalRequirment/functional_requirment.md` (FR V009), `docs/FunctionalRequirment/logs/V008-functional_requirment.md`, `docs/FunctionalRequirment/release.md`.
