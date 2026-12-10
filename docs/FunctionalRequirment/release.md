# Release Catatan Perubahan Dokumen

Berkas ini mencatat setiap versi dokumen yang dipensiunkan ke `logs/`. Satu dokumen satu `release.md` (ERD terpisah dari Functional Requirement), karena penomoran versi berjalan per dokumen.

## Aturan

1. Satu versi = satu perubahan dokumen yang diterima. Bukan per commit.
2. Berkas di `logs/` bersifat beku (immutable). Salah isi diperbaiki pada versi berikutnya, tidak pernah menyunting atau menghapus berkas lama.
3. `V001` adalah versi awal. Tidak ada versi yang dipensiunkan sebelum `V002` dibuat.
4. Format tanggal: `dd-mm-yyyy:HH:MM WIB`, jam 24 jam, zona Asia/Jakarta.
5. Koreksi editorial (typo, format tabel, tautan) dicatat sebagai baris `editorial` tanpa menambah versi dan tanpa memensiunkan berkas.
6. Dokumen di `logs/` hanya berpindah tempat saat versi baru diterima. Waktu `Dibuat` = waktu git mencatat isi versi itu pertama kali masuk repositori.

## Riwayat

| Versi | Berkas | Dibuat | Dipensiunkan | Jenis | Ringkasan | Alasan | Rujukan |
|---|---|---|---|---|---|---|---|
| V001 | logs/V001-functional_requirment.md | 17-11-2026:17:45 WIB | 25-11-2026:09:28 WIB | minor | Versi awal; 58 FR dalam 12 kelompok, termasuk `FR-PRF-04` (foto profil) | Baseline dokumen | `profile-avatar-and-role-home` |
| V002 | logs/V002-functional_requirment.md | 25-11-2026:09:28 WIB | 01-12-2026:08:20 WIB | major | FR-KOS-01/05/06/07/08, FR-SRC-03/06/08, FR-KTK-03/04, FR-ADM-VER-01, FR-ADM-REP-01, dan FR-DSH-01 disesuaikan dengan tipe kamar, dokumen izin per bangunan, master data, dan kartu per kost; FR-ADM-MST-01/02/03 baru untuk CRUD master data | Tipe kamar sebagai unit yang diiklankan dan katalog terkurasi | `restructure-kost-catalog` |
| V003 | functional_requirment.md | 01-12-2026:08:20 WIB | 05-12-2026:18:14 WIB | minor | FR-SRC-02 memakai radius maksimum pilihan 1/2/3/5/10 km dengan bawaan 1 km dan menandai lokasi pencarian dengan penanda peta berbeda dari penanda kost | Radius 10 km terlalu luas dan lokasi pencarian sulit ditemukan pada peta | `public-kost-search` |
| V002 | logs/V002-functional_requirment.md | 25-11-2026:09:28 WIB | 29-11-2026:20:03 WIB | major | FR-KOS-01/05/06/07/08, FR-SRC-03/06/08, FR-KTK-03/04, FR-ADM-VER-01, FR-ADM-REP-01, dan FR-DSH-01 disesuaikan dengan tipe kamar, dokumen izin per bangunan, master data, dan kartu per kost; FR-ADM-MST-01/02/03 baru untuk CRUD master data | Tipe kamar sebagai unit yang diiklankan dan katalog terkurasi | `restructure-kost-catalog` |
| V003 | functional_requirment.md | 29-11-2026:20:03 WIB | 01-12-2026:08:20 WIB | minor | FR-ADM-MST-02 mencakup ikon aturan dari daftar ikon aplikasi | Master peraturan menyimpan ikon untuk tampilan seragam di formulir Pemilik Kost | `admin-manage-rules-with-icon-picker` |
| V003 | logs/V003-functional_requirment.md | 01-12-2026:08:20 WIB | 05-12-2026:18:14 WIB | minor | FR-SRC-02 memakai radius maksimum pilihan 1/2/3/5/10 km dengan bawaan 1 km dan menandai lokasi pencarian dengan penanda peta berbeda dari penanda kost | Radius 10 km terlalu luas dan lokasi pencarian sulit ditemukan pada peta | `public-kost-search` |
| V004 | logs/V004-functional_requirment.md | 05-12-2026:18:14 WIB | 06-12-2026:11:58 WIB | minor | Tambah `FR-FAV-01` sampai `FR-FAV-05`: Customer menyimpan, menghapus, dan melihat daftar favorit tipe kamar beserta status ketersediaan `tersedia`/`penuh`/`tidak tersedia`, ikon favorit pada kartu kost dengan dialog login untuk Guest, navbar publik tiga menu dengan tautan Favorit, filter tipe kost, hapus massal lewat checkbox, dan tombol WhatsApp pemilik | Customer membutuhkan titik simpan cepat dari daftar kost, akses favorit dari navigasi, dan daftar favorit yang stabil tanpa mengulang pencarian | `add-room-type-favorites` |
| V005 | logs/V005-functional_requirment.md | 06-12-2026:11:58 WIB | 06-12-2026:14:05 WIB | minor | `FR-PRF-03` diperluas ke Customer: Customer menyimpan atau mengosongkan nomor WhatsApp tanpa verifikasi, sedangkan perubahan nomor Pemilik Kost tetap berlaku setelah kode OTP | Customer perlu mengelola nomor kontaknya sendiri dari halaman akun | `add-customer-profile-page` |
| V006 | logs/V006-functional_requirment.md | 06-12-2026:14:05 WIB | 09-12-2026:17:40 WIB | major | Tambah peran `super_admin` dan `FR-ADM-USR-02`: Super Admin membuka seluruh area Admin dan dapat menonaktifkan atau mengaktifkan akun Admin, sementara perubahan status akun sendiri dan sesama Super Admin ditolak; aktor login dan pengelolaan pengguna disesuaikan | Pengelolaan akun Admin membutuhkan peran dengan kewenangan lebih tinggi tanpa menggandakan seluruh aturan Admin | `add-super-admin-and-user-management` |
| V007 | logs/V007-functional_requirment.md | 09-12-2026:17:40 WIB | 10-12-2026:00:12 WIB | major | Perbarui FR pengelolaan kost untuk bidang yang dapat diubah, transisi nonaktif/aktif, dua jalur penghapusan dan pengajuan ulang; perluas FR notifikasi untuk Admin aktif dan keputusan permintaan hapus | Siklus kelola kost pemilik membutuhkan aturan status, penghapusan, pengajuan ulang, dan notifikasi yang konsisten | `add-owner-kost-lifecycle` |
| V008 | functional_requirment.md | 10-12-2026:00:12 WIB | - | minor | `FR-DSH-02` diperluas: dashboard Admin menampilkan tiga KPI (kost menunggu verifikasi, aduan baru, dan kamar tersedia) serta ringkasan kost per status verifikasi, aduan per status dan kategori, dan pengguna per peran, seluruhnya dapat disaring menurut periode pengajuan atau pembuatan | Antrean verifikasi dan aduan perlu terlihat langsung di dashboard, tanpa halaman laporan terpisah | `add-admin-dashboard` |
