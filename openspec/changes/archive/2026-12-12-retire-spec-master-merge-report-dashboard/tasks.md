# Tasks

## 1. Persiapan bukti

- [x] 1.1 Cari seluruh rujukan `FR-ADM-MST-03`, `FR-ADM-REP-01`, `FR-ADM-REP-02`, `/admin/specifications`, dan `/admin/reports` di `docs/`, `openspec/specs/`, `app/`, `resources/js/`, dan `tests/`; catat setiap berkas yang harus diselaraskan. Verifikasi pencarian tidak menemukan route, controller, halaman, atau tes untuk keduanya.
- [x] 1.2 Periksa ulang teks FR-DSH-02 terhadap pemetaan isi REP-01/02 pada design.md; verifikasi setiap butir laporan mempunyai padanan tekstual pada dashboard.

## 2. Functional Requirement V012

- [x] 2.1 Hapus baris FR-ADM-MST-03, FR-ADM-REP-01, dan FR-ADM-REP-02 dari `docs/FunctionalRequirment/functional_requirment.md`; sesuaikan penyebutan total dari 67 menjadi 64 FR bila ada di dokumen; naikkan versi ke V012 dengan waktu `dd-mm-yyyy:HH:MM WIB`.
- [x] 2.2 Pensiunkan V011: salin versi V011 utuh ke `docs/FunctionalRequirment/logs/V011-functional_requirment.md`, perbarui baris V011 pada `release.md` (berkas menjadi path logs, waktu pensiun terisi), dan tambahkan baris V012 minor yang mencatat penghapusan FR-ADM-MST-03 serta peleburan FR-ADM-REP-01/02 ke FR-DSH-02.
- [x] 2.3 Verifikasi hitungan akhir: 64 baris FR, tidak ada kode terhapus yang masih dirujuk dokumen lain.

## 3. Dokumen pendukung

- [x] 3.1 Hapus baris Laporan dan Master Spesifikasi dari tabel halaman admin pada `docs/ARCHITECTURE.md` §5.4 dan rapikan nomor halaman; verifikasi tidak ada rujukan baris terhapus dari bagian lain dokumen.
- [x] 3.2 Selaraskan `docs/ROADMAP.md`: M4.3 tanpa FR-ADM-REP-01/02 dan fokus menjadi pengelolaan pengguna dengan laporan pada dashboard; hitungan FR pada ringkasan timeline menjadi 64; verifikasi status timeline M0, M2.1, dan M4.3 sudah Selesai sesuai bukti implementasi.
- [x] 3.3 Cari penyebutan total 67 FR dan Master Spesifikasi admin di `docs/OVERVIEW.md` serta dokumen lain; selaraskan yang masih menyebut keduanya sebagai fitur yang akan dibangun.

## 4. Delta spec

- [x] 4.1 Terapkan delta `domain/master-data`: requirement "Admin mengelola master data" hanya mencakup `facilities` dan `rules`; requirement bentuk data spesifikasi tidak berubah.
- [x] 4.2 Selaraskan kalimat Purpose `openspec/specs/domain/master-data/spec.md` yang menyebut spesifikasi dikelola Admin; verifikasi `openspec validate --specs` lulus.

## 5. Gate

- [x] 5.1 Jalankan `openspec validate --specs` dan `openspec validate retire-spec-master-merge-report-dashboard`.
- [x] 5.2 Pastikan tidak ada perubahan pada `app/`, `resources/js/`, `routes/`, `database/`, dan ERD pada diff change ini.
