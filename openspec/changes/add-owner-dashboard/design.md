# Design

## Context

`add-dashboard-foundation` sudah menyediakan rute `owner.dashboard`, pengalihan `/dashboard`, menu sidebar, dependensi `recharts`, dan komponen `ChartCard` di `resources/js/components/charts/chart-card.tsx` dengan kontrak props yang tetap. Change ini tidak mengubah berkas-berkas itu.

Data yang dibutuhkan sudah ada di `kosts` dan `room_types`, tanpa relasi booking. Keduanya memakai UUID dan soft delete. `KostPolicy@viewAny` membatasi ke Pemilik Kost aktif dan terverifikasi; controller tetap memanggil `Gate::authorize` sebagai gerbang terakhir.

Lihat `proposal.md` untuk alasan perubahan.

## Goals / Non-Goals

**Goals:**

- Satu controller dan satu halaman owner yang menghitung tiga kelompok data dengan dua query agregat.
- Tiga chart Recharts di atas `ChartCard`, plus tabel data yang setara.
- Filter `status` pada daftar kost owner.

**Non-Goals:**

- Rute, pengalihan, sidebar, pemasangan `recharts`, dan `ChartCard`.
- Dashboard Admin dan perluasan `FR-DSH-02`.
- Perubahan skema basis data.

## Decisions

### Agregasi: dua query, bukan loop relasi

Query 1 menghitung kost per status milik pengguna. Kelima status diisi nol bila tidak ada baris, sehingga props selalu lengkap dan chart tidak berubah bentuk.

Query 2 join `room_types` ke `kosts` milik pengguna dengan `kosts.status = 'disetujui'`, `room_types.status = 'aktif'`, dan `deleted_at` null pada kedua tabel. `deleted_at` tipe kamar ditulis eksplisit karena soft delete global scope tidak berlaku pada tabel hasil join.

```text
statusCounts  : 5 baris { status, count }
roomTotals    : { total, available, occupied }
occupancy     : baris { kost_id, kost_name, room_type_id,
                        room_type_name, total, available,
                        occupied, occupancy_pct }
```

`occupied = total - available`, `occupancy_pct = round(occupied / total * 100)`. `total > 0` dijamin check constraint. Urutan `kosts.name`, lalu `room_types.name`.

Alternatif yang ditolak: `withSum` per kost lalu dijumlahkan di PHP. Itu loop relasi, lebih banyak query, dan rawan N+1.

### Tiga chart di atas `ChartCard`

```text
status-bar-chart.tsx        BarChart horizontal, 5 kategori, Cell warna status
room-availability-chart.tsx BarChart horizontal, satu baris stacked tersedia/terisi
occupancy-chart.tsx         BarChart horizontal stacked per tipe kamar
```

Komponen khusus owner ini tinggal di `resources/js/components/charts/` bersama `chart-card.tsx` dari fondasi. Nama berkas tidak dipakai change Admin, sehingga kedua change tidak menyentuh berkas yang sama. Import per komponen dari `recharts`.

Semua `BarChart` memakai `layout="vertical"`, `ResponsiveContainer` di dalam `ChartCard`, dan `Bar` dengan `stackId` sama untuk segmen tersedia/terisi.

Warna memakai CSS variable token. `fill="var(--...)"` pada atribut SVG diuji lebih dulu; bila tidak terbaca, warna dibaca lewat `getComputedStyle` dan diteruskan sebagai nilai biasa. Ini risiko, bukan asumsi.

### Interaksi dan aksesibilitas

- Tooltip Recharts untuk hover dan fokus; `accessibilityLayer` diverifikasi di versi terpasang.
- Klik batang status memakai helper Wayfinder `owner/kosts` dengan query `status`.
- Klik batang tipe kamar menuju `owner.kosts.types.index` memakai `kost_id` pada baris.
- Ringkasan aksesibel disediakan lewat `description` `ChartCard`; tabel keterisian menjadi alternatif data.
- Angka persentase memakai pembulatan yang sama dengan query.

### Filter status pada daftar kost

`Owner\KostController@index` membaca `status` dan menerapkan `when(in_array(...))`. Nilai tidak dikenal diabaikan, sesuai spec. Daftar tetap memakai query milik pengguna.

Alternatif yang ditolak: validasi `Rule::in` yang menghasilkan 422. Spec menyatakan nilai tak dikenal diabaikan.

### Keadaan kosong dan tampilan

- Tanpa kost: kelima status bernilai nol dan tautan Ajukan Kost.
- Tanpa kost disetujui: panel kamar memakai `empty` dari `ChartCard`, bukan chart nol.
- Tata letak: kartu status dan komposisi berdampingan pada `lg`, bertumpuk di ponsel. Tabel C dalam `overflow-x-auto`.
- Recharts tanpa animasi awal agar tidak bertentangan dengan `prefers-reduced-motion`.

## Risks / Trade-offs

- [`fill` CSS variable tidak terbaca pada SVG] → uji lebih dulu, fallback `getComputedStyle`.
- [Aksesibilitas bawaan Recharts belum tentu memenuhi navigasi papan ketik] → uji Tab dan panah, tambah ringkasan teks dan tabel.
- [Angka chart berbeda dengan tabel] → satu sumber props, satu rumus persentase.
- [Ukuran bundle bertambah karena `recharts`] → dicatat di fondasi, diukur saat build change ini.

## Migration Plan

Tidak ada migrasi data. Urutan: query controller, halaman, tiga komponen chart, filter status, test. Rollback: kembalikan halaman ke kerangka fondasi dan hapus tiga komponen chart; data tidak terpengaruh.

## Open Questions

Tidak ada.
