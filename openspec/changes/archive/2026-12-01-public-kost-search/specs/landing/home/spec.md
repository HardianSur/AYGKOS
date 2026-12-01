# Spec Delta

## RENAMED Requirements

- FROM: `### Requirement: Panel pencarian tampil dalam keadaan belum aktif`
- TO: `### Requirement: Panel pencarian mengarah ke halaman pencarian`

## MODIFIED Requirements

### Requirement: Panel pencarian mengarah ke halaman pencarian

Halaman landing SHALL menampilkan panel pencarian aktif pada hero berisi isian lokasi dengan saran lokasi dan pilihan tipe kost. Kendali pengirim panel SHALL mengirim pengguna ke `/kosts` dengan lokasi terpilih dan tipe yang dipilih sebagai parameter, dan panel SHALL NOT menyatakan bahwa pencarian belum tersedia.

#### Scenario: Panel pencarian tampil

- **WHEN** halaman landing dirender
- **THEN** hero memuat isian lokasi yang menerima masukan dan pilihan tipe kost yang dapat dipilih, tanpa keterangan bahwa pencarian segera hadir

#### Scenario: Pengirim tidak dapat ditekan

- **WHEN** pengguna menekan kendali pengirim panel pencarian tanpa memilih lokasi maupun tipe
- **THEN** kendali berstatus aktif dan pengguna dibawa ke `/kosts` yang menampilkan hasil tanpa penyaringan lokasi dan tipe

#### Scenario: Masukan tidak menghilang tanpa penjelasan

- **WHEN** pengguna memilih saran lokasi dan tipe kost lalu menekan kendali pengirim
- **THEN** pengguna dibawa ke `/kosts` dengan parameter lokasi dan tipe tersebut, dan halaman itu menampilkan hasil yang sudah tersaring