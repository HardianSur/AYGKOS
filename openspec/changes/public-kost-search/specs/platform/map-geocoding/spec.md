# Spec Delta

## MODIFIED Requirements

### Requirement: Penandaan titik pada peta

Sistem SHALL menampilkan kost hasil pencarian sebagai titik pada peta, dan SHALL menampilkan ringkasan kost beserta tautan ke halaman detail ketika suatu titik dipilih. Peta SHALL memuat seluruh kost hasil filter, bukan hanya halaman daftar yang sedang tampil, dengan batas atas 200 titik.

#### Scenario: Peta menampilkan hasil

- **WHEN** pencarian menghasilkan satu atau lebih kost
- **THEN** peta menampilkan titik untuk setiap kost hasil filter beserta cakupan wilayah radius lokasi pencarian bila lokasi dipilih

#### Scenario: Lokasi pencarian ditandai berbeda

- **WHEN** peta menampilkan hasil pencarian dengan lokasi dipilih
- **THEN** lokasi pencarian ditandai penanda berbentuk cincin yang berbeda dari pin kost, beserta legenda yang menjelaskan kedua penanda

#### Scenario: Peta dan daftar berbeda cakupan

- **WHEN** pencarian menghasilkan 30 kost dan daftar kartu menampilkan 12 kost pada halaman pertama
- **THEN** peta tetap menampilkan 30 titik untuk seluruh hasil filter

#### Scenario: Jumlah titik melebihi batas

- **WHEN** pencarian menghasilkan lebih dari 200 kost
- **THEN** peta menampilkan 200 titik pertama menurut urutan yang berlaku dan memberi tahu pengguna bahwa jumlah titik dibatasi

#### Scenario: Titik dipilih

- **WHEN** pengguna memilih salah satu titik pada peta
- **THEN** sistem menampilkan ringkasan kost berupa nama, harga mulai dari, dan tautan menuju halaman detail

#### Scenario: Peta tanpa hasil

- **WHEN** pencarian tidak menghasilkan kost
- **THEN** peta tetap tampil pada lokasi pencarian tanpa titik kost