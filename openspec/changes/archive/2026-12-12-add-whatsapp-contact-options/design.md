# Design

## Keputusan

### Gerbang Guest memakai pola loginRedirect yang sudah ada

Frontend sudah mengirim `loginRedirect` (URI request) ke halaman detail, tombol Laporkan memakai `login.url({ query: { redirect: loginRedirect } })` untuk Guest, halaman login membawa `redirect` sebagai hidden input, dan `LoginResponse` mengembalikan path lokal yang aman. Pola yang sama dipakai tombol Hubungi Pemilik untuk Guest, sehingga tidak perlu endpoint kontak terautentikasi baru; endpoint `POST /kosts/{kost}/contact` yang dicatat ditunda pada ARCHITECTURE tetap tidak dibuat.

Sisi server menutup kebocoran: URL `wa.me` hanya dibangun bila `$request->user()` ada. Guest menerima URL `null` pada props, jadi tautan tidak dapat diambil dari payload halaman untuk melewati gerbang.

### Satu tombol Hubungi Pemilik saja, tanpa Ajukan Sewa

Keputusan eksplisit: cukup tombol Hubungi Pemilik yang sudah ada sebagai satu-satunya aksi kontak. Tidak ada tombol kedua dan tidak ada menu pilihan. Konsekuensinya FR-KTK-02 dan FR-KTK-04 tidak terpenuhi; ini dicatat sebagai penyimpangan sadar di proposal, requirement hasil (`SHALL NOT` menawarkan Ajukan Sewa), dan ROADMAP. Bila kelak diperlukan, pilihan dapat ditambah pada tombol yang sama tanpa mengubah template server.

### Template persis dari server

Normalisasi nomor (strip non-digit, awalan `0`/`8` menjadi `62`) adalah logika existing dan dipakai ulang. Prop `whatsappUrl` tetap satu URL dan kandungannya menjadi:

`Halo, saya {nama}, saya tertarik dengan {kost} - {tipe} ({harga}/bulan). Apakah masih tersedia? Berikut tautan postingannya: {url}`

`{nama}` adalah `users.name` pengguna yang login, `{harga}` diformat ribuan seperti sekarang, dan `{url}` adalah `route('kosts.rooms.show', [kost, roomType])` absolut. URL bernilai `null` bila nomor pemilik kosong atau pengguna belum login.

### Peran selain Customer dan Favorit tidak disentuh

Gerbang hanya berlaku untuk Guest. Pengguna login lain (termasuk Pemilik Kost dan Admin yang membuka halaman publik) mempertahankan visibilitas tombol saat ini dengan nama akunnya sebagai pengirim; pengetatan per peran di luar FR-KTK. Halaman favorit memiliki builder `whatsappUrl()` sendiri dengan template berbeda; menyelaraskannya adalah perubahan terpisah bila FR-KTK diperluas ke favorit.

## Risiko

- FR-KTK-02 dan FR-KTK-04 tetap tidak terpenuhi sesuai keputusan; mitigasinya pencatatan eksplisit pada proposal, spec hasil sinkronisasi, dan ROADMAP M3.2 agar tidak terbaca sebagai pekerjaan yang terlupa.
- URL absolut bergantung pada host request/`APP_URL`; tes membandingkan dengan keluaran `route()` yang sama sehingga tidak rapuh terhadap host.
- Guest yang sudah login sebagai peran lain tetap dapat membuka `wa.me`; diterima sebagai perilaku lama, bukan regresi dari change ini.
