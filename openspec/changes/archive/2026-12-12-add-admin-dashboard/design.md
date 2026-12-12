# Design

## Context

`add-dashboard-foundation` sudah menyediakan rute `admin.dashboard`, pengalihan `/dashboard` untuk Admin, menu sidebar, dependensi `recharts`, dan `ChartCard`. Change ini tidak mengubah rute maupun `recharts`; `ChartCard` tetap memakai prop `action` yang sudah ada untuk menampung penyaring, dan item sidebar "Admin" dihapus karena dashboard sudah dapat dibuka dari menu Dashboard.

`admin.kosts` sudah menerima filter `status` (`Admin\KostController@index`), dan tabel `complaints` sudah ada beserta model `Complaint` dengan status `baru`, `diproses`, `selesai` dan kategori `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, `lainnya`. Halaman penanganan aduan belum dibangun, jadi chart aduan tidak memiliki tujuan navigasi.

`room_types` menyimpan `available_rooms` dan `status`; hanya tipe `aktif` yang tampil di katalog. Tabel `roles` menyimpan satu baris per peran dan model `Role` sudah memiliki relasi `users`. Tidak ada tabel riwayat status, sehingga satu-satunya dimensi waktu untuk penyaringan periode adalah `created_at` pada `kosts`, `complaints`, dan `users`.

Lihat `proposal.md` untuk alasan perubahan.

## Goals / Non-Goals

**Goals:**

- Tiga KPI dan empat chart dengan empat query chart ditambah satu query kamar.
- Klik chart kost menuju daftar verifikasi tersaring.
- Penyaring periode `{prefix}_dari`/`{prefix}_sampai` pada setiap chart dengan kohort `created_at`, tanpa penyaring global.
- `FR-DSH-02` diperluas ke V009 beserta arsip versi lama dan baris `release.md`.

**Non-Goals:**

- Halaman penanganan aduan.
- Halaman laporan terpisah dan riwayat perubahan status.
- Rute, `recharts`, dan struktur `ChartCard` (hanya jarak kepala kartu dan lebar minimum judul).
- Dashboard Pemilik Kost.

## Decisions

### Agregasi: satu query per chart

Query 1 menghitung kost seluruh pengguna per status, tanpa soft delete. Query 2 menghitung aduan per status. Query 3 menghitung aduan per kategori. Query 4 memakai `Role::withCount('users')` sehingga peran tanpa akun ikut tampil nol tanpa pengisian manual. Query 5 menjumlahkan `available_rooms` tipe kamar aktif. Semua hasil diisi nol untuk nilai yang belum muncul, sehingga props selalu lengkap.

```text
kostStatusCounts        : 5 baris { status, count }
complaintStatusCounts   : 3 baris { status, count }
complaintCategoryCounts : 4 baris { category, count }
userRoleCounts          : satu baris per roles { role, count }
availableRooms          : integer
pendingKosts            : kostStatusCounts['menunggu_verifikasi']
newComplaints           : complaintStatusCounts['baru']
filters                 : { kost, aduan, kategori, pengguna }, tiap nilai { dari, sampai }
```

KPI diturunkan dari hasil query chart terkait, bukan query tambahan. `complaints` tidak memakai soft delete, jadi tidak ada filter `deleted_at`. Aduan per status dan per kategori dipisah karena masing-masing memiliki rentang tanggal sendiri.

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

### Filter periode: satu rentang per chart

Setiap chart membaca prefix query-nya sendiri: `kost` untuk chart kost, `aduan` untuk chart aduan per status, `kategori` untuk chart aduan per kategori, dan `pengguna` untuk chart pengguna per peran. Masing-masing prefix memakai kunci `{prefix}_dari` dan `{prefix}_sampai`. Nilai diparsing dengan pola `Admin\KostController::parseDate` (`Carbon::createFromFormat('Y-m-d')`), `sampai` diperpanjang ke akhir hari. Nilai tidak valid atau rentang terbalik diabaikan pada chart itu saja, bukan menghasilkan nol. Filter memakai `whereBetween('created_at', ...)` pada query chart terkait; kamar tersedia tidak tersentuh.

```text
kost_dari=2026-11-01&kost_sampai=2026-11-30&pengguna_dari=2026-12-01
  kost      -> created_at 2026-11-01 00:00 .. 2026-11-30 23:59, grup status sekarang
  aduan     -> tanpa rentang, seluruh aduan per status
  kategori  -> tanpa rentang, seluruh aduan per kategori
  pengguna  -> created_at sejak 2026-12-01, grup peran
  kamar     -> tidak difilter, label "saat ini"
  KPI       -> pendingKosts mengikuti filter kost, newComplaints mengikuti filter aduan
```

Rentang disimpan di query string agar hasil dapat dibagikan lewat URL, dan tiap form chart menggabungkan rentang barunya dengan prefix chart lain yang sedang aktif. Form yang sama merender ulang halaman lewat Inertia dengan `preserveState`; komponen form diberi `key` dari nilai rentang agar isian kembali sinkron setelah navigasi.

Alternatif yang ditolak: menyaring berdasarkan `reviewed_at`. Hanya kost yang punya kolom itu, dan artinya "diputuskan", bukan "dibuat".

Alternatif yang ditolak: satu penyaring global. Admin perlu membandingkan misalnya kost bulan lalu dengan aduan bulan ini tanpa saling menimpa.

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

Penyaring periode tampil sebagai satu tombol di kanan atas kepala setiap kartu chart, menampilkan rentang aktif atau "Semua". Tombol membuka panel berisi daftar rentang cepat (hari ini, kemarin, minggu ini, minggu lalu, bulan ini, bulan lalu, tahun ini, tahun lalu, semua) dan kalender dua bulan untuk rentang khusus, dengan tombol Batal dan Terapkan di kaki panel. Terapkan menulis `{prefix}_dari`/`{prefix}_sampai` lewat kunjungan Inertia sehingga hasil dapat dibagikan lewat URL, Batal menutup tanpa mengubah query, dan "Semua" menghapus kedua parameter chart itu. Di ponsel panel tampil sebagai dialog dari bawah agar tidak terpotong viewport. Navigasi menggabungkan seluruh prefix yang aktif sehingga filter chart lain dipertahankan.

### Aksesibilitas

- Tooltip hover dan fokus, `accessibilityLayer` diverifikasi di versi terpasang.
- Fokus papan ketik per batang dikirim ke `ChartFocusCanvas` lewat event DOM, bukan state chart, sehingga render tooltip tidak mengganti node SVG yang sedang fokus. Selama batang fokus, tooltip Recharts disembunyikan lewat CSS agar tidak tampil ganda setelah hover.
- Ringkasan aksesibel lewat `description` `ChartCard`.
- KPI berupa teks, bukan chart, agar angka kunci tetap terbaca pembaca layar tanpa grafik.
- Warna mengikuti token status yang sudah ada; aduan memakai palet netral agar tidak tertukar dengan status kost.

### Keadaan kosong

- Kost tanpa data: kelima status bernilai nol.
- Aduan tanpa data: panel aduan memakai `empty` `ChartCard` berisi pesan, bukan chart kosong.
- Chart dengan rentang tanpa data: status/kategori tetap tampil nol, aduan memakai pesan kosong, dan KPI terkait menampilkan nol.
- Halaman tanpa data sama sekali: KPI tetap tampil bernilai nol.

### Dokumen FR V009

`docs/FunctionalRequirment/functional_requirment.md` dinaikkan ke V009 dengan teks `FR-DSH-02` yang menyebut penyaring per chart. Versi V008 dipensiunkan ke `logs/V008-functional_requirment.md` dan baris V009 ditambahkan ke `release.md` pada change yang sama, sesuai aturan `openspec/config.yaml`. ERD tidak berubah.

## Risks / Trade-offs

- [Aduan belum punya halaman sehingga chart aduan tidak dapat diklik] → batang aduan tanpa tautan; klik diaktifkan saat M4.1 dibangun.
- [Aksesibilitas bawaan Recharts belum tentu memenuhi navigasi papan ketik] → uji Tab dan panah, sediakan ringkasan teks.
- [Nama status/kategori berbeda antara dokumen dan kode] → memakai nilai dari spec domain (`complaint-and-notification`) dan `Admin\KostController`.
- [Perubahan dokumen FR menyentuh berkas yang dipakai change lain] → hanya change ini yang menyentuh FR; coordinator harus memperhatikan urutan merge.
- [Filter periode disalahartikan sebagai riwayat status] → label rentang dan teks bantuan yang menyebut hitungan memakai tanggal pengajuan/pembuatan, bukan tanggal perubahan status.
- [Kamar tersedia ikut terfilter padahal tidak punya dimensi waktu] → angka tetap snapshot dan selalu diberi label "saat ini".
- [Empat kontrol filter membuat kepala kartu terasa ramai] → hanya satu tombol ringkas per kartu yang menampilkan rentang aktif; rincian baru muncul saat dibuka, dan di ponsel panel menjadi dialog.
- [Filter satu chart tidak sengaja menimpa filter chart lain] → navigasi menggabungkan seluruh prefix yang aktif, dan setiap kontrol memakai `key` dari rentangnya sendiri.

## Migration Plan

Tidak ada migrasi data. Urutan: parsing periode per chart di controller, pemisahan query aduan status/kategori, komponen penyaring per chart (popover di desktop, dialog di ponsel), halaman, test, dokumen V009. Rollback: kembalikan satu parser global dan penyaring di atas KPI, lalu kembalikan FR ke V008; data tidak terpengaruh.

## Open Questions

Tidak ada.
