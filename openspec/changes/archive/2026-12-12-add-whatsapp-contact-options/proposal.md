# Proposal

## Why

Dua kekurangan nyata pada tombol Hubungi Pemilik di halaman detail tipe kamar, dan main spec mengabadikan salah satunya:

- Template belum memuat nama lengkap Customer (FR-KTK-03), dan belum ada tautan URL ke postingan pada pesan.
- Guest langsung membuka `wa.me` tanpa login (FR-KTK-06), persis kebalikan teks FR. Requirement "Tombol Hubungi Pemilik membuka draf WhatsApp" pada `domain/kost-catalog` menyatakan Guest dapat memakai tombol tanpa login.

Keputusan scope untuk change ini: cukup tombol Hubungi Pemilik yang sudah ada. Pilihan Ajukan Sewa (FR-KTK-02 dan FR-KTK-04) sengaja tidak dibuat; penyimpangan dari teks FR ini dicatat eksplisit di proposal, spec, dan ROADMAP, bukan ditinggalkan diam-diam.

## What Changes

- Mempertahankan tombol Hubungi Pemilik yang sudah ada sebagai satu-satunya aksi kontak pada halaman detail. Tidak ada tombol Ajukan Sewa, tidak ada menu pilihan.
- Memperkaya template pesan di server dengan nama lengkap Customer yang login, nama kost, nama tipe kamar, harga sewa per bulan, dan URL absolut halaman detail tipe kamar sebagai tautan postingan. Pesan hanya menjadi draf pada WhatsApp dan tidak pernah terkirim otomatis.
- Mengarahkan Guest yang memilih tombol Hubungi Pemilik ke halaman login dengan pengembalian ke halaman detail semula, memakai pola `loginRedirect` yang sudah ada. URL `wa.me` tidak dikirim ke Guest dalam props halaman.
- Mempertahankan keterangan "Nomor belum tersedia" bila kost tidak memiliki nomor WhatsApp pemilik.
- Mengganti requirement kontak pada main spec `domain/kost-catalog` saat sinkronisasi archive.

## Capabilities

### New Capabilities

Tidak ada.

### Modified Capabilities

- `domain/kost-catalog`: requirement kontak diganti menjadi satu tombol Hubungi Pemilik dengan template lengkap dan gerbang login Guest, tanpa pilihan Ajukan Sewa.

## Impact

- `app/Http/Controllers/Search/RoomTypeDetailController.php`: `whatsappUrl()` diperbarui kandungannya (nama pengguna login dan URL postingan); URL hanya dibangun untuk pengguna yang sudah login; nama prop tetap `whatsappUrl`.
- `resources/js/pages/kosts/show.tsx`: satu `WhatsAppButton` seperti saat ini; halaman menghitung `loginHref` untuk Guest memakai pola `reportHref` existing dan meneruskannya ke komponen.
- `resources/js/components/kost/whatsapp-button.tsx`: menerima `{ url, loginHref }`; merender tautan login untuk Guest, tautan `wa.me` untuk pengguna login, atau keterangan nomor kosong. Satu-satunya pemakai adalah halaman detail.
- `tests/Feature/Search/RoomTypeDetailTest.php`: assertion template lama diganti untuk Customer yang login, ditambah cakupan Guest dan nomor kosong.
- `docs/ARCHITECTURE.md` §12: catatan FR-KTK-02/03/04/06 dan endpoint kontak ditunda diselaraskan, termasuk keputusan tanpa Ajukan Sewa; `docs/ROADMAP.md` M3.2: exit criteria Guest dicentang, criteria Ajukan Sewa ditandai tidak dikerjakan.
- Di luar scope: Ajukan Sewa (FR-KTK-02, FR-KTK-04) tidak dikerjakan sesuai keputusan di atas; halaman favorit (`FavoriteController` dan template baris favorit) tidak berubah; teks FR tidak berubah dalam change ini (penyimpangan Ajukan Sewa dan tambahan URL template dicatat pada spec; amendemen FR menunggu versi FR berikutnya); tidak ada route atau skema baru.
