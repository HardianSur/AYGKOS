# Proposal

## Why

FR-KOS-03, FR-KOS-04, FR-KOS-05, dan FR-KOS-10 sudah ada di dokumen tetapi belum punya route, Action, maupun halaman. Pemilik Kost hanya dapat mengajukan kost dan mengelola tipe kamar; kost yang ditolak tidak dapat diperbaiki, kost yang disetujui tidak dapat ditarik, dan tidak ada jalan menghapus kost sama sekali. Di sisi lain, Admin tidak pernah menerima notifikasi saat kost masuk antrean verifikasi, sehingga lonceng notifikasi Admin tidak pernah berbunyi untuk pengajuan baru.

## What Changes

- Menambah halaman ubah kost `/owner/kosts/{kost}/edit` dengan bidang yang boleh diubah terbatas: nama, tipe, deskripsi, fasilitas umum, peraturan kost, dan foto. Alamat, kota, serta koordinat terkunci.
- Dokumen izin hanya dapat diunggah ulang ketika kost berstatus `ditolak`, sehingga alasan penolakan berbasis dokumen tetap dapat diperbaiki (FR-KOS-10).
- Menambah aksi nonaktifkan dan aktifkan kembali dengan transisi `disetujui <-> nonaktif`. Kost `ditangguhkan` tidak dapat diaktifkan Pemilik Kost.
- Mengubah penghapusan kost menjadi dua jalur: `menunggu_verifikasi`, `ditolak`, dan `nonaktif` dihapus langsung; `disetujui` dan `ditangguhkan` harus mengajukan permintaan hapus kepada Admin beserta alasannya.
- Menambah kolom `deletion_requested_at`, `deletion_reason`, dan `deletion_rejection_reason` pada `kosts`. Selama permintaan menunggu, kost dibekukan dari ubah, aktif/nonaktif, dan pengajuan ulang; pemilik dapat membatalkan permintaannya.
- Admin menyetujui permintaan hapus lewat detail kost, yang menghapus kost beserta foto, tipe kamar, dokumen, dan berkasnya secara permanen; atau menolaknya dengan alasan yang dikirim ke pemilik.
- Mengajukan ulang kost `ditolak` mengembalikannya ke `menunggu_verifikasi` dan membersihkan `status_reason`, `reviewed_by`, serta `reviewed_at`.
- Menulis notifikasi bagi seluruh Admin aktif saat kost diajukan, diajukan ulang, atau diminta hapus; notifikasi bagi pemilik saat permintaan hapus disetujui atau ditolak.
- Mengarahkan notifikasi bertipe rujukan `kost` sesuai peran: Admin ke detail verifikasi, Pemilik Kost ke daftar kostnya.
- Memperbarui `docs/FunctionalRequirment/functional_requirment.md` ke **FR V005** (FR-KOS-03, FR-KOS-04, FR-KOS-05, FR-KOS-10, FR-NTF-02) dan `docs/ERD/erd.md` ke **ERD V010** (tiga kolom baru pada `kosts` serta nilai `notifications.type`). Nilai `notifications.type` pada ERD sekaligus dikoreksi karena kode sudah memakai `kost_disetujui` dan `kost_ditolak`, bukan `hasil_verifikasi_kost`.
- **BREAKING**: penghapusan kost berubah dari hapus lunak menjadi hapus permanen. Baris `kosts`, `room_types`, `photos`, `kost_documents`, dan pivot ikut hilang; aduan yang merujuk kost tetap aman karena `complaints.kost_id` memakai `nullOnDelete`.

Di luar scope: pencabutan penangguhan kost oleh Admin, tautan otomatis aduan ke penangguhan kost, penyuntingan alamat/kota/koordinat, riwayat audit penghapusan, dan perubahan tipe kamar.

## Capabilities

### New Capabilities

- `owner/kost-management`: ubah kost dengan bidang terbatas, unggah ulang dokumen saat ditolak, nonaktif/aktifkan, hapus langsung, ajukan dan batalkan permintaan hapus, serta ajukan ulang kost ditolak.
- `admin/kost-deletion-review`: penanda dan saringan permintaan hapus pada daftar verifikasi, detail permintaan, persetujuan yang menghapus permanen, dan penolakan beralasan.

### Modified Capabilities

- `domain/kost-catalog`: status kost bertambah transisi `ditolak -> menunggu_verifikasi`, `disetujui -> nonaktif`, dan `nonaktif -> disetujui`; penghapusan berubah menjadi permanen dan mengikuti dua jalur; permintaan hapus disimpan pada baris kost.
- `admin/kost-verification`: daftar verifikasi menampilkan penanda permintaan hapus dan menerima saringan baru.
- `notification/inbox`: notifikasi pengajuan dan permintaan hapus bagi Admin, notifikasi keputusan hapus bagi pemilik, serta pengarahan rujukan `kost` yang sadar peran.

## Impact

- `database/migrations/`: satu migrasi baru untuk tiga kolom `kosts`.
- `app/Models/Kost.php`: kolom baru pada fillable/cast dan relasi yang sudah ada.
- `app/Actions/Kost/`: `UpdateKost`, `DeactivateKost`, `ActivateKost`, `DeleteKost`, `RequestKostDeletion`, `CancelKostDeletion`, `ApproveKostDeletion`, `RejectKostDeletion`, `ResubmitKost`; `SubmitKost` menambah notifikasi Admin.
- `app/Http/Requests/Owner/UpdateKostRequest.php`, `RequestKostDeletionRequest.php`, `app/Http/Requests/Admin/RejectKostDeletionRequest.php`.
- `app/Http/Controllers/Owner/KostController.php` dan `app/Http/Controllers/Admin/KostController.php`, `app/Http/Controllers/Admin/KostDeletionController.php`.
- `app/Policies/KostPolicy.php`: kemampuan `update`, `deactivate`, `delete`, `requestDeletion`, dan `reviewDeletion`.
- `routes/web.php`: route ubah, status, hapus, permintaan hapus, dan keputusan Admin.
- `app/Http/Controllers/NotificationController.php`: pengarahan `kost` sadar peran. File ini juga disentuh `add-complaint-management`, sehingga kedua change tidak boleh di-merge bersamaan tanpa menyelesaikan konflik.
- `resources/js/pages/owner/kosts/{edit,index}.tsx`, `resources/js/pages/admin/kosts/{index,show}.tsx`.
- `tests/Feature/Owner/`, `tests/Feature/Admin/`, `tests/Feature/Notification/`.
- `docs/FunctionalRequirment/functional_requirment.md` (FR V005), `docs/ERD/erd.md` (ERD V010), `logs/` kedua dokumen, dan `release.md` kedua dokumen.
- `docs/ROADMAP.md`: M2.2 menjadi selesai setelah gate hijau.
