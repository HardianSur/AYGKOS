# Design

## Context

`add-dashboard-foundation` sudah menyediakan rute `admin.dashboard`, pengalihan `/dashboard` untuk Admin, menu sidebar, dependensi `recharts`, dan `ChartCard`. Change ini tidak mengubah berkas-berkas itu.

`admin.kosts` sudah menerima filter `status` (`Admin\KostController@index`), dan tabel `complaints` sudah ada beserta model `Complaint` dengan status `baru`, `diproses`, `selesai` dan kategori `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, `lainnya`. Halaman penanganan aduan belum dibangun, jadi chart aduan tidak memiliki tujuan navigasi.

`room_types` menyimpan `available_rooms` dan `status`; hanya tipe `aktif` yang tampil di katalog. Tabel `roles` menyimpan satu baris per peran dan model `Role` sudah memiliki relasi `users`. Tidak ada tabel riwayat status, sehingga satu-satunya dimensi waktu untuk penyaringan periode adalah `created_at` pada `kosts`, `complaints`, dan `users`.

Lihat `proposal.md` untuk alasan perubahan.

## Goals / Non-Goals

**Goals:**

- Tiga KPI dan empat chart dengan empat query agregat.
- Klik chart kost menuju daftar verifikasi tersaring.
- Penyaring periode `dari`/`sampai` yang memakai kohort `created_at`.
- `FR-DSH-02` diperluas ke V007 beserta arsip versi lama dan baris `release.md`.

**Non-Goals:**

- Halaman penanganan aduan.
- Halaman laporan terpisah dan riwayat perubahan status.
- Rute, sidebar, `recharts`, dan `ChartCard`.
- Dashboard Pemilik Kost.

## Decisions

### Agregasi: empat query

Query 1 menghitung kost seluruh pengguna per status, tanpa soft delete. Query 2 menghitung aduan per status dan per kategori. Query 3 menjumlahkan `available_rooms` tipe kamar aktif. Query 4 memakai `Role::withCount('users')` sehingga peran tanpa akun ikut tampil nol tanpa pengisian manual. Semua hasil diisi nol untuk nilai yang belum muncul, sehingga props selalu lengkap.

```text
kostStatusCounts        : 5 baris { status, count }
complaintStatusCounts   : 3 baris { status, count }
complaintCategoryCounts : 4 baris { category, count }
userRoleCounts          : satu baris per roles { role, count }
availableRooms          : integer
pendingKosts            : kostStatusCounts['menunggu_verifikasi']
newComplaints           : complaintStatusCounts['baru']
```

KPI diturunkan dari hasil query, bukan query tambahan. `complaints` tidak memakai soft delete, jadi tidak ada filter `deleted_at`.

Alternatif yang ditolak: satu query per chart. Empat query untuk seluruh halaman sudah cukup; memecah per chart menambah round-trip tanpa manfaat.

### Kamar tersedia: snapshot, bukan kohort

```text
sum(room_types.available_rooms)
  where room_types.status = 'aktif'
  and exists kost yang belum dihapus
```

Status verifikasi kost dan status aktif pemilik sengaja tidak disaring: Admin mengukur kapasitas internal, bukan hanya yang tampil publik. Angka ini tidak memakai rentang tanggal karena kamar tersedia adalah keadaan, bukan peristiwa; saat filter aktif halaman memberi label "saat ini".

Alternatif yang ditolak: `sum(total_rooms)` atau membatasi ke tipe kamar dengan `available_rooms > 0`. Keduanya mengubah arti "kamar tersedia".

### Pengguna per peran dibaca dari `roles`

`Role::query()->withCount(['users' => fn ($query) => $query->whereBetween('created_at', [$dari, $sampaiSelesai])])->orderBy('name')` menghasilkan satu baris per peran yang ada. `super_admin` yang ditambahkan change lain otomatis ikut muncul tanpa perubahan halaman.

Alternatif yang ditolak: daftar peran ditulis di controller lalu diisi nol. Daftar itu akan basi setiap ada peran baru.

### Filter periode: kohort `created_at`

`dari`/`sampai` diparsing dengan pola `Admin\KostController::parseDate` (`Carbon::createFromFormat('Y-m-d')`), `sampai` diperpanjang ke akhir hari. Nilai tidak valid atau rentang terbalik diabaikan seluruhnya, bukan menghasilkan nol. Filter memakai `whereBetween('created_at', ...)` pada `kosts`, `complaints`, dan `users`; kamar tersedia tidak tersentuh.

```text
dari=2026-11-01&sampai=2026-11-30
  kost      -> created_at 2026-11-01 00:00 .. 2026-11-30 23:59, grup status sekarang
  aduan     -> created_at dalam rentang, grup status/kategori sekarang
  pengguna  -> created_at dalam rentang, grup peran
  kamar     -> tidak difilter, label "saat ini"
```

Alternatif yang ditolak: menyaring berdasarkan `reviewed_at`. Hanya kost yang punya kolom itu, dan artinya "diputuskan", bukan "dibuat".

### Tiga KPI dan empat chart

```text
status-bar-chart.tsx         BarChart horizontal, kost per status
complaint-status-chart.tsx   BarChart horizontal, aduan per status
complaint-category-chart.tsx BarChart horizontal, aduan per kategori
role-bar-chart.tsx           BarChart horizontal, pengguna per peran

KPI: kost menunggu verifikasi, aduan baru, kamar tersedia
```

Komponen khusus Admin ini tinggal di `resources/js/components/charts/` dengan nama berkas yang tidak dipakai change owner, sehingga kedua change tidak menyentuh berkas yang sama.

Klik batang kost memakai helper Wayfinder `admin/kosts` dengan query `status`. Chart aduan dan chart pengguna hanya tooltip dan fokus, tanpa `onClick`, karena halaman tujuan belum ada.

Penyaring periode tampil di atas KPI sebagai dua input tanggal dan tombol terapkan/reset, memakai navigasi Inertia dengan query string, bukan state lokal, agar hasil filter dapat dibagikan lewat URL.

### Aksesibilitas

- Tooltip hover dan fokus, `accessibilityLayer` diverifikasi di versi terpasang.
- Ringkasan aksesibel lewat `description` `ChartCard`.
- KPI berupa teks, bukan chart, agar angka kunci tetap terbaca pembaca layar tanpa grafik.
- Warna mengikuti token status yang sudah ada; aduan memakai palet netral agar tidak tertukar dengan status kost.

### Keadaan kosong

- Kost tanpa data: kelima status bernilai nol.
- Aduan tanpa data: panel aduan memakai `empty` `ChartCard` berisi pesan, bukan chart kosong.
- Halaman tanpa data sama sekali: KPI tetap tampil bernilai nol.

### Dokumen FR V007

`docs/FunctionalRequirment/functional_requirment.md` dinaikkan ke V007 dengan teks `FR-DSH-02` yang diperluas. Versi V006 dipensiunkan ke `logs/V006-functional_requirment.md` dan baris V007 ditambahkan ke `release.md` pada change yang sama, sesuai aturan `openspec/config.yaml`. ERD tidak berubah.

## Risks / Trade-offs

- [Aduan belum punya halaman sehingga chart aduan tidak dapat diklik] → batang aduan tanpa tautan; klik diaktifkan saat M4.1 dibangun.
- [Aksesibilitas bawaan Recharts belum tentu memenuhi navigasi papan ketik] → uji Tab dan panah, sediakan ringkasan teks.
- [Nama status/kategori berbeda antara dokumen dan kode] → memakai nilai dari spec domain (`complaint-and-notification`) dan `Admin\KostController`.
- [Perubahan dokumen FR menyentuh berkas yang dipakai change lain] → hanya change ini yang menyentuh FR; coordinator harus memperhatikan urutan merge.
- [Filter periode disalahartikan sebagai riwayat status] → label rentang dan teks bantuan yang menyebut hitungan memakai tanggal pengajuan/pembuatan, bukan tanggal perubahan status.
- [Kamar tersedia ikut terfilter padahal tidak punya dimensi waktu] → angka tetap snapshot, diberi label "saat ini" saat filter aktif.

## Migration Plan

Tidak ada migrasi data. Urutan: query controller beserta parsing filter, empat komponen chart, halaman dan penyaring, test, dokumen V007. Rollback: kembalikan halaman ke kerangka fondasi, hapus komponen chart, dan kembalikan FR ke V006; data tidak terpengaruh.

## Open Questions

Tidak ada.
