# Tasks

## 1. Skema dan model

- [x] 1.1 Buat migrasi penambahan `status_before_freeze` (varchar 20, nullable) pada `room_types`, lalu tambahkan kolom itu ke `RoomType` (fillable dan docblock); verifikasi `php artisan migrate` berhasil dan tes skema memastikan kolom nullable tersedia.
- [x] 1.2 Pastikan `ditangguhkan` dapat disimpan tanpa perubahan constraint, lalu verifikasi tes menyimpan tipe kamar berstatus `ditangguhkan` berhasil dan `status_before_freeze` tetap kosong pada baris baru.

## 2. Pembekuan dan pemulihan

- [x] 2.1 Implementasi `FreezeKostRoomTypes` dan `RestoreKostRoomTypes` dengan satu UPDATE set-based; verifikasi tes memastikan tipe `aktif` dan `nonaktif` berubah menjadi `ditangguhkan` dengan status sebelumnya tersimpan, lalu kembali persis dan kolom sebelumnya kosong.
- [x] 2.2 Panggil pembekuan di dalam transaksi `RequestKostDeletion` setelah conditional update berhasil; verifikasi tes memastikan seluruh tipe kamar kost berubah menjadi `ditangguhkan` saat permintaan dicatat dan tidak ada yang berubah saat permintaan ditolak karena status atau permintaan ganda.
- [x] 2.3 Bungkus `CancelKostDeletion` dalam transaksi, panggil pemulihan setelah penanda dihapus; verifikasi tes memastikan tipe `aktif` kembali `aktif`, tipe `nonaktif` tetap `nonaktif`, dan `status_before_freeze` kosong.
- [x] 2.4 Panggil pemulihan di dalam transaksi `RejectKostDeletion`; verifikasi tes HTTP Admin memastikan penolakan mengembalikan status persis, menyimpan alasan, dan mengosongkan status sebelum beku.
- [x] 2.5 Verifikasi atomisitas: buat tes yang menggagalkan pembekuan setelah penanda permintaan ditulis, lalu pastikan `deletion_requested_at` kosong dan seluruh status tipe kamar tidak berubah.
- [x] 2.6 Verifikasi persetujuan Admin: buat kost dengan tipe kamar beku, setujui permintaan, lalu pastikan kost dan seluruh tipe kamarnya hilang dari basis data.

## 3. Larangan mutasi backend

- [x] 3.1 Tambahkan syarat `deletion_requested_at === null` pada `RoomTypePolicy@create`, `update`, `delete`, dan `changeStatus` tanpa mengubah `viewAny`; verifikasi tes HTTP memastikan keempat mutasi dijawab 403 saat beku dan halaman daftar tetap 200.
- [x] 3.2 Tambahkan trait `GuardsRoomTypeFreeze` yang mengunci baris kost dan melempar `ValidationException` saat beku, lalu panggil di dalam transaksi `CreateRoomType`, `UpdateRoomType`, `UpdateRoomTypeStatus`, dan `DeleteRoomType`; verifikasi tes memanggil Action langsung saat beku dan memastikan data tidak berubah.
- [x] 3.3 Verifikasi tidak ada mutasi yang lolos lewat route langsung: tes HTTP mengirim tambah, ubah, hapus, dan ubah status tanpa melewati UI, lalu memastikan tidak ada baris tipe kamar yang berubah.

## 4. Antarmuka

- [x] 4.1 Kirim `isFrozen` dan status `ditangguhkan` dari `RoomTypeController@index`; verifikasi tes Inertia memastikan prop tersedia saat beku dan daftar tetap tampil.
- [x] 4.2 Perbarui `owner/kosts/types/index.tsx` untuk menampilkan keterangan beku serta menyembunyikan tombol tambah dan aksi ubah/hapus/status; verifikasi `npm.cmd run check` dan `npm.cmd run types:check` lulus.
- [x] 4.3 Perbarui dialog konfirmasi "Ajukan hapus" pada `owner/kosts/index.tsx` agar menyebut semua tipe kamar akan berstatus `ditangguhkan` selama menunggu; verifikasi teks tampil pada dialog dan `npm.cmd run types:check` lulus.

## 5. Dokumen versi

- [x] 5.1 Perbarui `docs/ERD/erd.md` ke V012: kolom `room_types.status_before_freeze`, status `ditangguhkan`, dan catatan pembekuan; verifikasi tidak ada entitas atau kolom lain yang berubah tanpa sengaja.
- [x] 5.2 Pensiunkan ERD V011: salin ke `docs/ERD/logs/V011-erd.md`, perbarui baris `V011` pada `docs/ERD/release.md`, lalu tambahkan baris `V012` dengan waktu dan ringkasan yang benar.
- [x] 5.3 Perbarui `docs/FunctionalRequirment/functional_requirment.md` ke V009: FR-KOS-05 menyebut pembekuan tipe kamar dan pemulihan status, FR-KOS-07 menyebut larangan pengelolaan saat menunggu; verifikasi tidak ada FR lain yang berubah tanpa sengaja.
- [x] 5.4 Pensiunkan FR V008: salin ke `docs/FunctionalRequirment/logs/V008-functional_requirment.md`, perbarui baris `V008` pada `docs/FunctionalRequirment/release.md`, lalu tambahkan baris `V009` dengan waktu dan ringkasan yang benar.

## 6. Integrasi dan gate

- [x] 6.1 Jalankan `composer test` (Pint, PHPStan level 7, Pest) dan pastikan seluruh pemeriksaan lulus.
- [x] 6.2 Jalankan `npm.cmd run check`, `npm.cmd run types:check`, dan `npm.cmd run build`, lalu pastikan ketiganya lulus.
- [x] 6.3 Jalankan `npx.cmd @fission-ai/openspec validate add-kost-deletion-room-freeze --strict` dan pastikan validasi lulus.
- [x] 6.4 Tinjau diff: pastikan tidak ada perubahan di luar task, tidak ada arsip lama yang tertimpa, dan tidak ada secret atau kode mati.

## Workflow follow-up

- Arsipkan change setelah review dan seluruh gate hijau.
- Jangan commit atau push sebelum pemilik task memintanya.
