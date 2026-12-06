# Proposal

## Why

Customer dan Pemilik Kost belum dapat mengajukan aduan, Admin belum punya antrean penanganan, dan pengadu tidak menerima kabar saat aduannya ditanggapi. Tabel `complaints` serta `complaint_attachments` sudah ada sejak M1, tetapi belum ada route, controller, halaman, policy, maupun Action yang memakainya. Roadmap M4.1 masih `Belum` dan FR-NTF-02 bagian aduan belum punya pemicu.

## What Changes

- Menambah halaman pengajuan aduan `/complaints/create` untuk Customer dan Pemilik Kost: kategori `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, atau `lainnya`, judul, deskripsi, kost terkait, dan maksimal tiga lampiran foto/PDF.
- Mewajibkan pemilihan kost hanya untuk kategori `laporan_kost`; kategori lain tidak merujuk kost. Pilihan kost berasal dari katalog publik dan dicari lewat combobox, bukan daftar ratusan baris.
- Menyimpan lampiran secara opsional ke disk privat `complaints/{id}/`, maksimal 3 berkas 5 MB, dengan transaksi yang membersihkan berkas bila penyimpanan gagal.
- Menambah riwayat aduan `/complaints` dan detail `/complaints/{complaint}` milik pengguna sendiri, berisi status `Baru`, `Diproses`, `Selesai`, isi aduan, lampiran bertanda tangan, dan tanggapan Admin.
- Menambah antrean Admin `/admin/complaints` dengan filter status dan kategori yang bertahan pada URL, paginasi, serta halaman detail berisi data pengadu, kost terkait, dan lampiran.
- Menambah aksi Admin mengubah status dan menulis tanggapan; `handled_by` dan `responded_at` ikut terisi.
- Menulis notifikasi `aduan_diperbarui` bagi pengadu di dalam transaksi tanggapan yang sama, lalu mengarahkan notifikasi itu ke detail aduan.
- Menambah pintu masuk navigasi: dropdown pengguna Customer, sidebar Pemilik Kost, dan sidebar Admin. Navbar publik tetap tiga menu sesuai FR-FAV-05.
- Aduan tidak dapat diubah atau dihapus pengguna; aduan berakhir dengan status `selesai`.

Di luar scope: perubahan dasar pembuatan notifikasi keputusan kost yang sudah ada, tautan chart dashboard Admin (menunggu `add-admin-dashboard` selesai), laporan statistik Admin (FR-ADM-REP), penghapusan aduan, riwayat tanggapan berulang, notifikasi realtime, dan perubahan skema basis data.

## Capabilities

### New Capabilities

- `complaint/submission`: pengajuan aduan oleh Customer dan Pemilik Kost beserta validasi kategori, kost terkait, lampiran privat, riwayat, dan detail milik sendiri.
- `admin/complaint-handling`: antrean aduan Admin dengan filter status dan kategori, detail beserta lampiran, serta tanggapan yang mengubah status.

### Modified Capabilities

- `notification/inbox`: notifikasi tanggapan aduan bagi pengadu dan pengarahan notifikasi bertipe `complaint` ke detail aduan.

## Impact

- `routes/web.php`: grup `/complaints` untuk Customer dan Pemilik Kost, grup `/admin/complaints` untuk Admin.
- `app/Http/Controllers/ComplaintController.php`, `app/Http/Controllers/Admin/ComplaintController.php`.
- `app/Http/Requests/Complaint/StoreComplaintRequest.php`, `app/Http/Requests/Admin/RespondComplaintRequest.php`; `app/Http/Requests/Uploads/ComplaintAttachmentUploadRequest.php` diselaraskan menjadi opsional.
- `app/Actions/Complaint/SubmitComplaint.php`, `app/Actions/Complaint/RespondToComplaint.php`.
- `app/Policies/ComplaintPolicy.php`.
- `app/Http/Controllers/NotificationController.php`: pengarahan rujukan `complaint`.
- `resources/js/pages/customer/complaints/{index,create,show}.tsx`, `resources/js/pages/owner/complaints/{index,create,show}.tsx`, `resources/js/components/complaints/`, `resources/js/pages/admin/complaints/{index,show}.tsx`.
- `resources/js/components/landing/landing-navbar.tsx`, `resources/js/components/app-sidebar.tsx`, `resources/js/types/`.
- `tests/Feature/Complaint/`, `tests/Feature/Admin/ComplaintTest.php`, `tests/Feature/Notification/`.
- `docs/ROADMAP.md`: status M4.1 dan bagian aduan M4.2. Tidak ada perubahan `docs/ERD/erd.md` maupun `docs/FunctionalRequirment/functional_requirment.md`, sehingga tidak ada versi dokumen baru.

## Dependencies

- Skema `complaints`, `complaint_attachments`, `notifications`, model, dan `PrivateFileUrl` sudah tersedia.
- Tautan chart aduan pada dashboard Admin baru dapat ditambahkan setelah change `add-admin-dashboard` selesai; change ini hanya memastikan daftar aduan menerima filter `status` dan `category` dari URL.