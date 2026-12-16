# Proposal

## Why

Dua target dokumen tidak pernah dibangun dan kini tidak lagi diperlukan sebagai fitur terpisah:

- FR-ADM-MST-03 mewajibkan halaman admin Master Spesifikasi (`/admin/specifications`). Yang terpakai di produk hanya data `specifications` sebagai master tertutup: model, migrasi, pivot, dan seeder ada, dan nilai spesifikasi diisi Pemilik Kost pada form tipe kamar. Tidak ada kebutuhan nyata bagi Admin mengelola baris spesifikasi lewat UI.
- FR-ADM-REP-01/02 dan target halaman Laporan (`/admin/reports`) tertinggal dari implementasi. Dashboard Admin (FR-DSH-02, termasuk filter periode per chart) sudah menampilkan seluruh isi laporan: jumlah kost per status, kamar tersedia, pengguna per peran, dan aduan per status. Halaman laporan terpisah akan menduplikasi dashboard.

## What Changes

- Menghapus baris FR-ADM-MST-03 dari Functional Requirement. Entitas `specifications` tetap: model, tabel, pivot `room_type_specifications`, dan `SpecificationSeeder` tidak berubah, nilai spesifikasi tetap diisi Pemilik Kost dari master tertutup.
- Menghapus baris FR-ADM-REP-01 dan FR-ADM-REP-02. Isinya dinyatakan tercakup FR-DSH-02 pada dashboard Admin, yang sudah terimplementasi termasuk filter periode per chart.
- Menurunkan total FR dari 67 menjadi 64. FR dinaikkan ke **V012**, V011 diarsipkan ke `docs/FunctionalRequirment/logs/V011-functional_requirment.md`, dan `release.md` diperbarui dalam change yang sama.
- Mengubah capability `domain/master-data`: requirement "Admin mengelola master data" tidak lagi mencakup `specifications`; requirement bentuk data "Master spesifikasi menyimpan jenis masukan dan satuan" tetap berlaku. Kalimat Purpose yang menyebut spesifikasi dikelola Admin diselaraskan saat implementasi.
- Menghapus baris halaman Laporan dan Master Spesifikasi dari tabel halaman admin di `docs/ARCHITECTURE.md` §5.4, dan menyelaraskan fokus M4.3 ROADMAP menjadi pengelolaan pengguna dengan laporan tercakup dashboard.
- Tidak ada perubahan kode aplikasi, route, atau skema basis data.

## Capabilities

### New Capabilities

Tidak ada.

### Modified Capabilities

- `domain/master-data`: pengelolaan admin hanya untuk `facilities` dan `rules`; `specifications` menjadi master tertutup yang dikelola lewat seeder/kode.

## Impact

- `docs/FunctionalRequirment/functional_requirment.md`: **V012** (hapus FR-ADM-MST-03, FR-ADM-REP-01, FR-ADM-REP-02; penyesuaian hitungan 67 menjadi 64 FR; FR-DSH-02 tidak berubah teks karena sudah mencakup isi laporan).
- `docs/FunctionalRequirment/logs/V011-functional_requirment.md` baru dan `docs/FunctionalRequirment/release.md` diperbarui dalam change yang sama.
- `docs/ARCHITECTURE.md` §5.4: hapus baris Laporan dan Master Spesifikasi, nomor halaman dirapikan.
- `docs/ROADMAP.md`: M4.3 tanpa FR-ADM-REP; hitungan FR pada ringkasan timeline menjadi 64.
- `openspec/specs/domain/master-data/spec.md` disinkronkan saat archive.
- Di luar scope: model, migrasi, seeder spesifikasi, form tipe kamar, dan dashboard Admin tidak berubah. ERD tidak berubah.
