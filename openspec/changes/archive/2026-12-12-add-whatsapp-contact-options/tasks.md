# Tasks

## 1. Template server

- [x] 1.1 Perbarui `RoomTypeDetailController::whatsappUrl()` dengan normalisasi nomor existing; kandungan pesan persis design.md (nama pengguna login, nama kost, nama tipe kamar, harga terformat, URL `route('kosts.rooms.show', ...)`); kembalikan `null` bila nomor pemilik kosong atau pengguna belum login. Nama prop tetap `whatsappUrl`; tidak ada varian atau URL kedua.

## 2. Tes server

- [x] 2.1 Perbarui tes template pada `tests/Feature/Search/RoomTypeDetailTest.php`: bertindak sebagai Customer bernama tetap, assert `whatsappUrl` persis termasuk nama Customer, harga, dan URL posting ter-`rawurlencode`.
- [x] 2.2 Tambah tes Guest: `whatsappUrl` null dan `loginRedirect` tetap URI halaman detail.
- [x] 2.3 Perbarui tes nomor kosong menjadi Customer login: `whatsappUrl` null.

## 3. Frontend

- [x] 3.1 Ubah `WhatsAppButton` menerima `{ url: string | null, loginHref: string | null }`: `loginHref` ada berarti render tautan login berlabel Hubungi Pemilik bergaya sama tanpa `target="_blank"`; `url` ada berarti tautan `wa.me` dengan `target="_blank"`, ikon, dan focus ring existing; keduanya null berarti keterangan "Nomor belum tersedia". Tidak ada menu atau tombol kedua.
- [x] 3.2 Ubah `kosts/show.tsx`: hitung `loginHref` hanya bila pengguna null memakai pola `reportHref` existing (`login.url({ query: { redirect: loginRedirect } })`), selain itu null; teruskan `whatsappUrl` dan `loginHref` ke satu-satunya `WhatsAppButton` yang ada.
- [x] 3.3 Jalankan `npm run types:check` dan `npm run check`; perbaiki typecheck/lint yang muncul dari perubahan props komponen.

## 4. Spec dan dokumen

- [x] 4.1 Terapkan delta `domain/kost-catalog`: requirement kontak menjadi satu tombol Hubungi Pemilik dengan template lengkap, gerbang login Guest, dan tanpa Ajukan Sewa; verifikasi requirement hasil sinkronisasi identik dengan delta.
- [x] 4.2 Selaraskan `docs/ARCHITECTURE.md`: catatan §12 mengenai FR-KTK-02/03/04/06 dan keputusan endpoint `POST /kosts/{kost}/contact` diperbarui sesuai gerbang loginRedirect, template ber-URL, dan keputusan tanpa Ajukan Sewa.
- [x] 4.3 Selaraskan `docs/ROADMAP.md` M3.2: centang exit criteria Guest kembali ke detail setelah login dengan bukti tes langkah 2; exit criteria Ajukan Sewa tidak dicentang dan ditandai tidak dikerjakan sesuai keputusan.

## 5. Gate

- [x] 5.1 Jalankan tes terkait: `php artisan test --filter=RoomTypeDetail` dan pastikan `FavoriteTest` tetap lulus tanpa perubahan pada `FavoriteController`.
- [x] 5.2 Jalankan `composer test`, `npm run check`, `npm run types:check`, dan `npm run build`.
- [x] 5.3 Jalankan `openspec validate add-whatsapp-contact-options` dan `openspec validate --specs` setelah sinkronisasi; verifikasi diff tidak menyentuh `app/Http/Controllers/Customer/FavoriteController.php`, spec favorit, atau menambah komponen menu.
