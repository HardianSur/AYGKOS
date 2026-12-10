# Design

## Context

Lihat `proposal.md` untuk motivasi. Kondisi yang membentuk pendekatan ini:

- `RequestKostDeletion` sudah menulis penanda permintaan di dalam `DB::transaction`, sedangkan `CancelKostDeletion` belum memakai transaksi dan `RejectKostDeletion` sudah memakai transaksi.
- `KostPolicy` menegakkan pembekuan pada kemampuan `update`, `deactivate`, `activate`, `delete`, `requestDeletion`, dan `resubmit` dengan memeriksa `deletion_requested_at`.
- `RoomTypePolicy` hanya memeriksa kepemilikan; keempat Action tipe kamar sudah memakai transaksi sendiri.
- Status tipe kamar saat ini hanya `aktif` dan `nonaktif`, tanpa constraint basis data pada kolom `status`, sehingga nilai baru tidak memerlukan perubahan tipe kolom.
- Filter publik (`RoomType::scopeTampilDetail`, `Kost::scopeTampilPublik`, `Kost::activeRoomTypeAggregates`) dan `Favorite::availabilityStatus` hanya menghitung status `aktif`.
- `RoomTypeController@index` mengirim daftar tipe kamar ke satu halaman; tidak ada halaman detail tipe kamar terpisah untuk pemilik.

## Goals / Non-Goals

**Goals:**

- Membekukan dan mengembalikan seluruh tipe kamar secara atomik bersama penanda permintaan hapus.
- Menyimpan status sebelumnya tanpa menebak, sehingga `nonaktif` tidak berubah menjadi `aktif` saat dipulihkan.
- Menolak seluruh mutasi tipe kamar saat beku pada lapisan backend, termasuk bila permintaan dikirim langsung.
- Menjaga tampilan publik dan favorit konsisten tanpa logika baru di setiap halaman.

**Non-Goals:**

- Halaman detail tipe kamar baru untuk pemilik.
- Pencabutan status `ditangguhkan` tipe kamar oleh Admin di luar pembatalan/penolakan permintaan hapus.
- Notifikasi khusus saat tipe kamar dibekukan atau dipulihkan.
- Riwayat audit perubahan status tipe kamar.

## Decisions

### Kolom `status_before_freeze` pada `room_types`

Satu migrasi menambah kolom nullable `status_before_freeze` bertipe `varchar(20)` setelah `status`. Kolom ini hanya diisi saat pembekuan dan dikosongkan saat pemulihan. Alternatif tabel riwayat terpisah ditolak karena hanya satu status sebelumnya yang dibutuhkan dan tidak ada riwayat yang ditampilkan.

Nilai `ditangguhkan` tidak memerlukan migrasi tambahan karena `room_types.status` berupa string tanpa constraint enumerasi. ERD dan FR diperbarui agar nilai itu terdokumentasi.

### Pembekuan dan pemulihan memakai satu UPDATE set-based

`FreezeKostRoomTypes` menjalankan satu UPDATE pada seluruh baris belum terhapus milik kost:

```text
status_before_freeze = status
status               = ditangguhkan
```

`RestoreKostRoomTypes` menjalankan satu UPDATE pada baris yang `status_before_freeze` tidak kosong:

```text
status               = status_before_freeze
status_before_freeze = null
```

PostgreSQL mengevaluasi seluruh ekspresi `SET` dari nilai baris lama, sehingga status dan status sebelumnya tidak saling menimpa. Satu UPDATE juga membuat pembekuan/pemulihan seluruh tipe kamar tidak dapat separuh jadi. Baris yang sudah `ditangguhkan` sebelum pembekuan tidak disentuh dan tidak memiliki status sebelumnya, sehingga tetap `ditangguhkan` bila dipulihkan.

Alternatif memuat baris satu per satu lalu menyimpan di PHP ditolak: lebih banyak query, lebih mudah lupa satu baris, dan tidak menambah kejelasan.

### Urutan transaksi

- `RequestKostDeletion`: conditional update kost lebih dulu; bila tidak ada baris terpengaruh, transaksi berhenti sebelum pembekuan. Setelah penanda tertulis, panggil `FreezeKostRoomTypes`. Kegagalan pembekuan membatalkan penanda permintaan.
- `CancelKostDeletion`: bungkus conditional update dan `RestoreKostRoomTypes` dalam satu transaksi baru.
- `RejectKostDeletion`: setelah conditional update dan sebelum notifikasi, panggil `RestoreKostRoomTypes` di dalam transaksi yang sudah ada.
- `DeleteKost`: tidak berubah; `forceDelete` menghapus tipe kamar beserta seluruh baris turunannya, jadi tidak ada pemulihan.

### Policy dan Action sama-sama menjaga pembekuan

`RoomTypePolicy` menambahkan syarat `deletion_requested_at === null` pada `create`, `update`, `delete`, dan `changeStatus`; `viewAny` tetap hanya memeriksa kepemilikan. Ini memberi 403 pada seluruh endpoint HTTP.

Karena route model dapat dibaca sebelum permintaan hapus lain commit, setiap Action mutasi juga memanggil trait kecil `GuardsRoomTypeFreeze` di dalam transaksinya. Trait itu mengunci baris `kosts` dengan `lockForUpdate`, lalu melempar `ValidationException` bila penanda permintaan terisi atau kost sudah tidak ada. Penguncian baris kost yang sama dengan `RequestKostDeletion` membuat kedua jalur berurutan: permintaan hapus menunggu mutasi tipe kamar selesai, atau mutasi tipe kamar melihat penanda yang sudah commit dan ditolak.

Alternatif hanya policy ditolak karena masih ada celah balapan antarpermintaan dan pemanggilan Action dari konsol/tes tidak melewati policy.

### UI mengikuti penanda beku dari controller

`RoomTypeController@index` mengirim `isFrozen` dan status `ditangguhkan` pada setiap baris. Halaman daftar:

- menampilkan keterangan bahwa tipe kamar dibekukan sampai permintaan hapus diputuskan;
- menyembunyikan tombol tambah dan seluruh aksi ubah/hapus/status;
- tetap menampilkan daftar dan detail data yang ada.

Formulir tambah dan ubah tetap ada di route, tetapi tidak tertaut saat beku dan tetap ditolak backend bila dibuka langsung. Dialog "Ajukan hapus" pada `owner/kosts/index.tsx` menambahkan kalimat bahwa semua tipe kamar akan berstatus `ditangguhkan` selama menunggu.

### Tampilan publik dan favorit tidak memerlukan kode baru

Karena semua filter publik mensyaratkan `status = aktif`, tipe kamar `ditangguhkan` otomatis hilang dari landing, pencarian, detail, dan agregat kamar tersedia. Kost yang seluruh tipe kamarnya beku tidak lagi memenuhi `scopeTampilPublik`, sehingga hilang dari hasil pencarian.

`Favorite::availabilityStatus` sudah mengembalikan `tidak_tersedia` untuk status selain `aktif`; tidak ada perubahan kode. Spec favorit diperjelas agar `ditangguhkan` termasuk kondisi itu.

## Risks / Trade-offs

- [Pemulihan menimpa perubahan status yang dilakukan Admin saat beku] -> Selama beku, mutasi tipe kamar ditolak; hanya pembatalan/penolakan yang memulihkan, jadi tidak ada perubahan sah yang hilang.
- [Baris `room_types` yang sudah `ditangguhkan` sebelum pembekuan tidak punya status sebelumnya] -> Tidak ada jalur sah yang menghasilkan keadaan itu; baris seperti itu tetap `ditangguhkan` setelah pemulihan, bukan ditebak menjadi `aktif`.
- [Kunci baris kost menambah kontensi] -> Hanya berlaku selama transaksi singkat dan mencegah balapan yang justru merusak pembekuan.
- [Permintaan hapus dan mutasi tipe kamar berjalan bersamaan] -> Keduanya mengunci baris kost yang sama dengan urutan kost lalu tipe kamar, sehingga tidak ada deadlock baru.
- [UI menyembunyikan kendali tetapi route tetap ada] -> Policy dan Action tetap menolak, dan tes HTTP membuktikan penolakan backend.

## Migration Plan

1. Jalankan migrasi penambahan `status_before_freeze`; tidak ada backfill karena nullable dan hanya dipakai permintaan baru.
2. Deploy Action pembekuan/pemulihan, policy, guard Action, controller, dan halaman.
3. Rollback: jalankan `migrate:rollback` setelah memastikan tidak ada permintaan hapus yang masih menunggu, karena kolom status sebelumnya ikut hilang. Tipe kamar yang sudah `ditangguhkan` perlu dikembalikan manual bila rollback dilakukan saat permintaan masih menunggu.

## Open Questions

Tidak ada.
