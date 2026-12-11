# Proposal

## Why

Aduan berkategori `laporan_kost` saat ini hanya menyimpan `kost_id`, sehingga Admin tidak tahu tipe kamar mana yang dilaporkan padahal masalahnya sering spesifik pada satu tipe kamar. Halaman detail tipe kamar juga tidak punya jalur langsung untuk melaporkan kamar tersebut, sehingga pengguna harus menyalin konteks ke formulir umum. Data demo belum memuat aduan dan seluruh kost dikreasikan acak 120 hari, sehingga dashboard Admin tidak memperagakan sebaran per bulan.

## What Changes

- `complaints` menyimpan `room_type_id` (UUID, FK `room_types`, `nullOnDelete`) sebagai rujukan opsional tipe kamar yang dilaporkan.
- Halaman detail tipe kamar (`/kosts/{kost}/tipe/{roomType}`) menampilkan tombol **Laporkan** yang membuka formulir aduan berisi kost dan tipe kamar terkunci; Guest diarahkan ke halaman masuk lalu kembali ke detail.
- Formulir aduan umum tetap menyediakan pilihan kost (`KostCombobox`) untuk `laporan_kost`; jalur ber-room menjadi tambahan, bukan pengganti.
- Validasi menolak `room_type_id` yang bukan milik `kost_id` terpilih dan menolak `room_type_id` untuk kategori selain `laporan_kost`.
- Detail dan daftar aduan pengguna serta halaman Admin menampilkan tipe kamar terkait bila ada.
- `DemoDataSeeder` menyebar `created_at` seluruh kost dan tipe kamar ke tiga bulan berbeda (Oktober, November, Desember), dan membuat aduan demo bervariasi kategori/status, termasuk aduan ber-room, tersebar pada tiga bulan yang sama.

## Capabilities

### New Capabilities

- (tidak ada; tidak ada capability baru)

### Modified Capabilities

- `complaint/submission`: formulir menerima rujukan tipe kamar untuk `laporan_kost`, jalur pengajuan dari halaman detail tipe kamar, dan detail aduan menampilkan tipe kamar terkait.
- `domain/complaint-and-notification`: setiap baris `complaints` boleh merujuk satu tipe kamar selain kost, dengan aturan hapus yang sama seperti `kost_id`.
- `platform/demo-data-seeder`: seeder demo membuat aduan demo dan menyebar tanggal kost, tipe kamar, serta aduan ke tiga bulan berbeda.

## Impact

- Migrasi baru `add_room_type_id_to_complaints_table`.
- `app/Models/Complaint.php` (relasi `roomType()`), `app/Http/Requests/Complaint/StoreComplaintRequest.php` (aturan `room_type_id`), `app/Actions/Complaint/SubmitComplaint.php` (persist), `app/Http/Controllers/ComplaintController.php` (`create()` menerima `kost`/`room`, `detail()` mengirim tipe kamar), `app/Http/Controllers/Search/RoomTypeDetailController.php` (flag boleh-lapor + `loginRedirect`).
- Frontend: `resources/js/pages/kosts/show.tsx` (tombol Laporkan), `resources/js/components/complaints/complaint-form.tsx` (mode terkunci), `resources/js/components/complaints/types.ts`, `resources/js/components/complaints/complaint-detail.tsx`, `resources/js/pages/admin/complaints/show.tsx`.
- `database/seeders/DemoDataSeeder.php` (sebaran bulan + pembuatan aduan) dan `tests/Feature/Seeders/DemoDataSeederTest.php`.
- Tests: `tests/Feature/Complaint/ComplaintSubmissionTest.php`, `tests/Feature/Search/RoomTypeDetailTest.php`.
- Dokumen: ERD V012 → **V013** (`docs/ERD/erd.md`), FR V009 → **V010** (`docs/FunctionalRequirment/functional_requirment.md`, FR-ADU-01), versi lama dibekukan di `logs/`, baris `release.md` ditambah.