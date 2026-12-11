# Tasks

## 1. Skema dan model aduan

- [x] 1.1 Buat migrasi `add_room_type_id_to_complaints_table` (`foreignUuid('room_type_id')->nullable()->constrained('room_types')->nullOnDelete()->after('kost_id')`, `down` drop kolom) dan jalankan `php artisan migrate`, verifikasi kolom ada lewat `php artisan db:table complaints`
- [x] 1.2 Tambah `room_type_id` ke `#[Fillable]` dan docblock `app/Models/Complaint.php`, tambah relasi `roomType(): BelongsTo` dengan `withDefault()` seperti `kost()`, verifikasi `phpstan analyse` tetap bersih

## 2. Validasi dan penyimpanan

- [x] 2.1 Tambah `room_type_id` (`nullable`, `uuid`) ke `StoreComplaintRequest::rules()` dan aturan milik-kost di `after()` (tipe kamar harus milik `kost_id` katalog; abaikan untuk kategori selain `laporan_kost`), verifikasi test submission baru lolos
- [x] 2.2 Simpan `room_type_id` di `SubmitComplaint` (kosongkan untuk kategori selain `laporan_kost`, sejajar `kostId()`), verifikasi test aduan ber-room menyimpan `kost_id`+`room_type_id`

## 3. Jalur Laporkan dari detail tipe kamar

- [x] 3.1 `ComplaintController::create()` membaca `kost`/`room` query, memuat kost (scope `tampilKatalog`) dan tipe kamar (milik kost, `tampilDetail`), abaikan bila tidak valid, kirim prop `locked: {kost, room}` bila lengkap; verifikasi test `GET /complaints/create?kost=..&room=..` mengirim prop `locked`
- [x] 3.2 `RoomTypeDetailController` menambah penanda boleh-lapor yang sudah tersedia (`loginRedirect` ada; tambah `report_url`/`can_report`) untuk halaman detail, verifikasi test `RoomTypeDetailTest` memuat prop tersebut
- [x] 3.3 `resources/js/pages/kosts/show.tsx`: tombol **Laporkan** di area tipe kamar, Guest diarahkan ke `login?redirect=...`, pengguna berhak ke `report_url`; verifikasi `npm run types:check` dan `npm run check` lolos
- [x] 3.4 `ComplaintForm` menerima prop `locked?: {kost, room}`; bila ada, sembunyikan kategori dan `KostCombobox`, tampilkan kost+tipe kamar tetap, kirim `kost_id`+`room_type_id` tersembunyi; tanpa prop perilaku lama utuh; verifikasi form umum tetap menampilkan combobox dan form terkunci tidak
- [x] 3.5 Tampilkan tipe kamar terkait di `complaint-detail` pengguna dan `admin/complaints/show`; tambah tipe ke `components/complaints/types.ts`; verifikasi `npm run types:check` lolos

## 4. Seeder demo

- [x] 4.1 Tambah helper sebaran tanggal (tiga bulan berakhir bulan berjalan) dan pakai di `buildKosts()` (ganti `subDays(120 - ...)`) serta `insertRoomTypes()` (ikut `created_at` kost); `reviewed_at` relatif ke `created_at` kost; verifikasi test seeder baru: setiap bulan terisi dan `reviewed_at >= created_at`
- [x] 4.2 Tambah `insertComplaints()` dipanggil setelah `insertFavorites`; buat aduan penuh kategori/status, sebagian ber-room (tipe kamar aktif milik kost), `created_at` dari helper dan tidak mendahului kost yang dirujuk; verifikasi test: setiap kategori & status terwakili, aduan ber-room valid
- [x] 4.3 Perbarui `purge()` menghapus `complaints` akun demo sebelum `kosts` dan `forceDelete` pengguna; verifikasi `DemoDataSeederTest` pemanggilan ganda menjaga jumlah aduan dan lolos

## 5. Dokumentasi versi

- [x] 5.1 Bekukan `docs/ERD/erd.md` V012 ke `logs/V012-erd.md`, naikkan versi berkas utama ke V013 dengan kolom `complaints.room_type_id`; verifikasi kedua berkas ada dan versi utama V013
- [x] 5.2 Bekukan `docs/FunctionalRequirment/functional_requirment.md` V009 ke `logs/V009-functional_requirment.md`, naikkan ke V010 dan perbarui FR-ADU-01 (tipe kamar opsional + jalur detail tipe kamar); verifikasi versi utama V010
- [x] 5.3 Tambah baris perubahan ke `release.md` untuk V013 ERD dan V010 FR; verifikasi baris tercatat

## 6. Verifikasi integrasi

- [x] 6.1 Jalankan `composer test`, `npm run check`, `npm run types:check`, `npm run build`; semua hijau, lalu `openspec validate add-complaint-room-reference --strict` bersih