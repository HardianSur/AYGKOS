# Spec Delta

## MODIFIED Requirements

### Requirement: Daftar aduan dapat disaring status dan kategori

Antrean SHALL menerima penyaring `status` bernilai `baru`, `diproses`, atau `selesai`, `category` bernilai `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, atau `lainnya`, dan pencarian teks bebas `q`. Pencarian `q` SHALL mencocokkan judul, deskripsi, nama atau email pengadu, dan nama kost terkait secara tidak peka huruf besar-kecil. Ketiga parameter SHALL dapat dipakai bersamaan, nilainya SHALL bertahan pada URL dan paginasi, dan nilai penyaring yang tidak dikenal SHALL diabaikan sebagai tanpa penyaring.

#### Scenario: Saring status dan kategori bersamaan

- **WHEN** Admin membuka antrean dengan `status=diproses` dan `category=laporan_kost`
- **THEN** hanya aduan yang memenuhi kedua nilai itu yang tampil

#### Scenario: Penyaring bertahan saat berpindah halaman

- **WHEN** Admin membuka halaman kedua dari hasil yang tersaring
- **THEN** penyaring yang sama tetap diterapkan

#### Scenario: Nilai penyaring tidak dikenal diabaikan

- **WHEN** Admin membuka antrean dengan `status=kadaluarsa`
- **THEN** antrean tampil tanpa penyaring status dan tidak memuat galat

#### Scenario: Pencarian teks bebas

- **WHEN** Admin membuka antrean dengan `q` yang cocok dengan judul, deskripsi, pengadu, atau nama kost sebuah aduan
- **THEN** hanya aduan yang cocok dengan `q` yang tampil

#### Scenario: Pencarian digabung dengan penyaring

- **WHEN** Admin membuka antrean dengan `q` dan `status=baru`
- **THEN** hanya aduan yang cocok dengan `q` dan berstatus `baru` yang tampil

#### Scenario: Pencarian kosong atau hanya spasi diabaikan

- **WHEN** Admin membuka antrean dengan `q` kosong atau hanya spasi
- **THEN** antrean tampil tanpa penyaring pencarian dan tidak memuat galat
