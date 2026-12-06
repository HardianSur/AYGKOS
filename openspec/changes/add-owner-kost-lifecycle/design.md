# Design

## Context

Lihat `proposal.md` untuk motivasi. Kondisi yang membentuk pendekatan ini:

- `KostPolicy` sudah membedakan jalur pemilik dan Admin, dan `KostController` Admin sudah memakai pola filter yang dibersihkan di controller.
- `UpdateRoomType` memberi pola yang persis dibutuhkan untuk ubah beserta foto: berkas baru ditulis lebih dulu, baris diubah dalam transaksi, berkas lama dihapus setelah commit, dan kegagalan menghapus berkas baru saat transaksi gagal.
- `SubmitKost` menulis berkas sebelum transaksi dan membersihkannya pada `Throwable`. Pola itu dipertahankan, dengan notifikasi Admin ditambahkan di dalam transaksi.
- `ReviewsKost` sudah memakai conditional update agar dua Admin tidak memutuskan hal yang sama dua kali. Pola itu dipakai untuk keputusan hapus.
- `NotificationController@read` masih mengarahkan semua rujukan `kost` ke `owner.kosts.index`, sehingga Admin yang menerima notifikasi kost akan mendapat 403.
- `notifications.type` di ERD tidak cocok dengan kode: kode menulis `kost_disetujui` dan `kost_ditolak`, ERD mencantumkan `hasil_verifikasi_kost`.
- `complaints.kost_id` memakai `nullOnDelete` dan notifikasi tidak memakai foreign key, sehingga penghapusan permanen aman bagi keduanya.
- `add-complaint-management` juga mengubah `NotificationController@read` dan requirement pengarahan notifikasi.

## Goals / Non-Goals

**Goals:**

- Satu jalur ubah kost yang membatasi bidang, dengan pengecualian dokumen hanya saat `ditolak`.
- Penghapusan permanen yang aman dan terekam permintaannya sebelum dieksekusi.
- Notifikasi Admin yang masuk di transaksi yang sama dengan perubahan data.
- Notifikasi kost yang tidak salah arah per peran.

**Non-Goals:**

- Pencabutan penangguhan oleh Admin.
- Menautkan aduan ke penangguhan secara otomatis.
- Riwayat audit penghapusan atau pemulihan kost.
- Indeks khusus untuk permintaan hapus; jumlah kost belum menuntutnya.

## Decisions

### Ubah kost memakai allowlist bidang

`UpdateKost` hanya membaca kunci `name`, `type`, `description`, `facilities`, `rules`, `photos`, `remove_photos`, `primary_photo_id`, dan `documents`. `UpdateKostRequest` tidak mendefinisikan aturan untuk `address`, `city`, `latitude`, atau `longitude`, sehingga nilai itu tidak pernah masuk ke `validated()`.

Dokumen hanya diproses bila `$kost->status === 'ditolak'`. Pada status lain, kunci `documents` diabaikan sebelum Action dipanggil; validasi tidak menolak permintaan, hanya tidak mengubah apa pun, sesuai spec.

Alternatif yang ditolak: menambah kolom penanda "bidang terkunci" di basis data. Batas ini aturan aplikasi, bukan data.

### Foto mengikuti pola UpdateRoomType

Foto baru disimpan lebih dulu, lalu dalam transaksi: hapus baris foto yang diminta, buat baris foto baru, tetapkan foto utama. Bila setelah perubahan tidak ada foto tersisa, transaksi dibatalkan dengan `ValidationException`.

Alternatif yang ditolak: menyimpan seluruh foto sebagai satu "set" dan mengganti semuanya. Itu menghapus foto yang tidak diminta berubah dan memperbesar risiko kehilangan berkas.

### Nonaktif dan aktif memakai conditional update

`DeactivateKost` melakukan `update` dengan syarat `status = 'disetujui'`; `ActivateKost` dengan syarat `status = 'nonaktif'`. Bila tidak ada baris terpengaruh, Action melempar `ValidationException` agar dua tab atau dua permintaan bersamaan tidak saling menimpa.

Tidak ada status sebelumnya yang disimpan. Aktivasi selalu kembali ke `disetujui`, sesuai FR-KOS-04 dan exit criteria roadmap.

### Penghapusan memakai satu Action permanen

`DeleteKost` mengumpulkan path foto (disk `public`) dan dokumen (disk `local`) sebelum transaksi, menjalankan `forceDelete()` di dalam transaksi, lalu menghapus berkas setelah commit. Kegagalan menghapus berkas dicatat ke log dan tidak membatalkan penghapusan, karena baris sudah hilang dan berkas yatim lebih ringan daripada kegagalan yang terlihat pengguna.

`forceDelete` memicu `cascadeOnDelete` untuk `photos`, `room_types`, `kost_documents`, `kost_facilities`, dan `kost_rules`, termasuk tipe kamar yang sudah dihapus lunak.

Alternatif yang ditolak: soft delete lalu hapus anak satu per satu. Itu mempertahankan baris yang tidak dapat dipulihkan lewat fitur apa pun, sementara `kost_documents` tidak punya `deleted_at`.

### Permintaan hapus disimpan pada baris kost

Satu migrasi menambah tiga kolom nullable:

```text
deletion_requested_at     timestamp
deletion_reason           text, nullable
deletion_rejection_reason text, nullable
```

Permintaan dianggap menunggu bila `deletion_requested_at` tidak kosong. Penolakan mengosongkan `deletion_requested_at` dan `deletion_reason`, lalu mengisi `deletion_rejection_reason`; kolom alasan penolakan tidak pernah dipakai sebagai penanda status.

Alternatif yang ditolak: tabel `kost_deletion_requests`. Satu kost hanya boleh punya satu permintaan aktif, dan tidak ada riwayat yang dibutuhkan, jadi tabel terpisah menambah join dan kode tanpa manfaat.

### Permintaan hapus membekukan kost

Predikat beku adalah `deletion_requested_at !== null`. Saat beku, `UpdateKost`, `DeactivateKost`, `ActivateKost`, `ResubmitKost`, dan `RequestKostDeletion` menolak dengan `ValidationException`. `CancelKostDeletion` hanya mengosongkan `deletion_requested_at`, `deletion_reason`, dan `deletion_rejection_reason`.

Alternatif yang ditolak: membiarkan ubah saat permintaan menunggu. Admin akan memutuskan penghapusan atas data yang sudah berubah, dan alasan permintaan bisa jadi tidak lagi relevan.

### Ajukan ulang memakai conditional update

`ResubmitKost` melakukan `update` dengan syarat `status = 'ditolak'` dan permintaan hapus kosong, mengubah status menjadi `menunggu_verifikasi` serta mengosongkan `status_reason`, `reviewed_by`, dan `reviewed_at` dalam transaksi yang sama dengan notifikasi Admin.

### Notifikasi Admin memakai satu helper

Satu private method pada Action terkait (atau satu kelas kecil `NotifyAdmins`) mengambil `User::query()->where('is_active', true)` dengan peran `admin` lalu menulis satu baris per Admin di dalam transaksi pemanggil:

```text
type           pengajuan_kost | permintaan_hapus_kost
message        nama kost + keadaan
reference_type kost
reference_id   kost.id
read_at        null
```

Penulisan notifikasi yang gagal membatalkan transaksi, sesuai requirement notifikasi yang ditulis bersama perubahan data.

Alternatif yang ditolak: satu baris notifikasi "broadcast" dengan banyak penerima. Skema `notifications` menyimpan satu penerima per baris dan lonceng menghitung per pengguna.

### Pengarahan notifikasi kost memakai peran

`NotificationController@read` bercabang pada peran untuk rujukan `kost`:

```text
admin        -> admin.kosts.show, fallback admin.kosts.index bila kost sudah tidak ada
pemilik_kost -> owner.kosts.index
lainnya      -> notifications.index
```

Fallback diperlukan karena notifikasi `kost_dihapus` tetap menyimpan `reference_id` setelah baris kost hilang. Notifikasi aduan tetap ditangani change `add-complaint-management`; change ini hanya menyentuh cabang `kost`.

### UI memakai halaman yang sudah ada

- `owner/kosts/index.tsx`: aksi per kartu (Ubah, Nonaktifkan/Aktifkan, Hapus atau Ajukan hapus, Batalkan permintaan) dan penanda permintaan menunggu.
- `owner/kosts/edit.tsx`: formulir bidang terbatas; unggah dokumen hanya tampil saat `ditolak`; dialog konfirmasi hapus.
- `admin/kosts/index.tsx`: kolom penanda permintaan hapus dan penyaring `permintaan_hapus=1`.
- `admin/kosts/show.tsx`: bagian permintaan hapus berisi alasan dan waktu, tombol Setujui dengan konfirmasi, serta formulir Tolak beralasan.

## Risks / Trade-offs

- [Penghapusan permanen tidak dapat dibatalkan] -> Hanya dua jalur, keduanya lewat konfirmasi; test memastikan status lain tidak dapat memicu `forceDelete`.
- [Hapus berkas gagal setelah commit] -> Dicatat ke log; tidak ada baris yang menunjuk berkas yatim, dan tidak ada kegagalan yang terlihat pengguna.
- [Notifikasi ke semua Admin bisa banyak] -> Satu baris per Admin per peristiwa; jumlah Admin kecil dan lonceng sudah berpaginasi.
- [Kolom penolakan tersimpan setelah permintaan dibatalkan] -> Semua predikat memakai `deletion_requested_at`, bukan keberadaan alasan penolakan.
- [Konflik dengan `add-complaint-management`] -> Keduanya menyentuh `NotificationController@read` dan requirement pengarahan notifikasi. Arsipkan salah satu lebih dulu, lalu rebase change kedua; jangan merge bersamaan.
- [Admin membuka notifikasi kost yang sudah dihapus] -> Fallback ke daftar verifikasi mencegah 404.
- [Perubahan `notifications.type` hanya dokumen] -> Tidak ada constraint basis data pada kolom `type`, jadi tidak ada migrasi untuk nilai baru; ERD hanya dikoreksi agar cocok dengan kode.

## Migration Plan

1. Jalankan migrasi penambahan tiga kolom; tidak ada backfill karena semua nullable dan hanya berlaku untuk permintaan baru.
2. Deploy kode Action, route, policy, halaman, lalu notifikasi.
3. Rollback: hapus route dan halaman, lalu `migrate:rollback`. Data kost yang sudah dihapus permanen tidak dapat dipulihkan; itu konsekuensi yang diterima.

## Open Questions

Tidak ada.
