# Design

## Context

`add-dashboard-foundation` sudah menyediakan rute `admin.dashboard`, pengalihan `/dashboard` untuk Admin, menu sidebar, dependensi `recharts`, dan `ChartCard`. Change ini tidak mengubah berkas-berkas itu.

`admin.kosts` sudah menerima filter `status` (`Admin\KostController@index`), dan tabel `complaints` sudah ada beserta model `Complaint` dengan status `baru`, `diproses`, `selesai` dan kategori `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, `lainnya`. Halaman penanganan aduan belum dibangun, jadi chart aduan tidak memiliki tujuan navigasi.

Lihat `proposal.md` untuk alasan perubahan.

## Goals / Non-Goals

**Goals:**

- Dua KPI dan tiga chart dengan dua query agregat.
- Klik chart kost menuju daftar verifikasi tersaring.
- `FR-DSH-02` diperluas ke V005 beserta arsip versi lama dan baris `release.md`.

**Non-Goals:**

- Halaman penanganan aduan dan laporan periodik.
- Rute, sidebar, `recharts`, dan `ChartCard`.
- Dashboard Pemilik Kost.

## Decisions

### Agregasi: dua query

Query 1 menghitung kost seluruh pengguna per status, tanpa soft delete. Query 2 menghitung aduan per status dan per kategori. Kedua hasil diisi nol untuk nilai yang belum muncul, sehingga props selalu lengkap.

```text
kostStatusCounts        : 5 baris { status, count }
complaintStatusCounts   : 3 baris { status, count }
complaintCategoryCounts : 4 baris { category, count }
pendingKosts            : kostStatusCounts['menunggu_verifikasi']
newComplaints           : complaintStatusCounts['baru']
```

KPI diturunkan dari hasil query, bukan query ketiga. `complaints` tidak memakai soft delete, jadi tidak ada filter `deleted_at`.

Alternatif yang ditolak: satu query per chart. Tiga query untuk data yang bisa diambil dua.

### Tiga chart di atas `ChartCard`

```text
status-bar-chart.tsx         BarChart horizontal, kost per status
complaint-status-chart.tsx   BarChart horizontal, aduan per status
complaint-category-chart.tsx BarChart horizontal, aduan per kategori
```

Komponen khusus Admin ini tinggal di `resources/js/components/charts/` dengan nama berkas yang tidak dipakai change owner, sehingga kedua change tidak menyentuh berkas yang sama.

Klik batang kost memakai helper Wayfinder `admin/kosts` dengan query `status`. Chart aduan hanya tooltip dan fokus, tanpa `onClick`, karena halaman tujuan belum ada.

### Aksesibilitas

- Tooltip hover dan fokus, `accessibilityLayer` diverifikasi di versi terpasang.
- Ringkasan aksesibel lewat `description` `ChartCard`.
- KPI berupa teks, bukan chart, agar angka kunci tetap terbaca pembaca layar tanpa grafik.
- Warna mengikuti token status yang sudah ada; aduan memakai palet netral agar tidak tertukar dengan status kost.

### Keadaan kosong

- Kost tanpa data: kelima status bernilai nol.
- Aduan tanpa data: panel aduan memakai `empty` `ChartCard` berisi pesan, bukan chart kosong.
- Halaman tanpa data sama sekali: KPI tetap tampil bernilai nol.

### Dokumen FR V005

`docs/FunctionalRequirment/functional_requirment.md` dinaikkan ke V005 dengan teks `FR-DSH-02` yang diperluas. Versi V004 dipensiunkan ke `logs/V004-functional_requirment.md` dan baris V005 ditambahkan ke `release.md` pada change yang sama, sesuai aturan `openspec/config.yaml`. ERD tidak berubah.

## Risks / Trade-offs

- [Aduan belum punya halaman sehingga chart aduan tidak dapat diklik] → batang aduan tanpa tautan; klik diaktifkan saat M4.1 dibangun.
- [Aksesibilitas bawaan Recharts belum tentu memenuhi navigasi papan ketik] → uji Tab dan panah, sediakan ringkasan teks.
- [Nama status/kategori berbeda antara dokumen dan kode] → memakai nilai dari spec domain (`complaint-and-notification`) dan `Admin\KostController`.
- [Perubahan dokumen FR menyentuh berkas yang dipakai change lain] → hanya change ini yang menyentuh FR; coordinator harus memperhatikan urutan merge.

## Migration Plan

Tidak ada migrasi data. Urutan: query controller, tiga komponen chart, halaman, test, dokumen V005. Rollback: kembalikan halaman ke kerangka fondasi, hapus tiga komponen chart, dan kembalikan FR ke V004; data tidak terpengaruh.

## Open Questions

Tidak ada.
