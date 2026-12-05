# nearby-places Specification

## Purpose

Menyediakan informasi tempat terdekat di sekitar kost dari penyedia Places sehingga halaman detail tipe kamar memberi konteks lokasi tanpa memblokir tampilan ketika penyedia gagal.

## Requirements

### Requirement: Lokasi sekitar diambil dari penyedia Places

Halaman detail tipe kamar SHALL menampilkan section `Lokasi sekitar` berisi paling banyak tiga tempat terdekat dari koordinat kost. Pengambilan SHALL memakai kategori whitelist tetap, satu tempat terdekat per kategori, radius 1 km, dan hanya tempat yang berada di dalam radius tersebut.

#### Scenario: Tempat terdekat tampil

- **WHEN** koordinat kost memiliki beberapa tempat pada kategori whitelist di dalam radius 1 km
- **THEN** section menampilkan paling banyak tiga tempat, masing-masing mewakili kategori berbeda, diurutkan dari yang terdekat

#### Scenario: Tidak ada tempat di dalam radius

- **WHEN** tidak ada tempat pada kategori whitelist di dalam radius 1 km
- **THEN** section `Lokasi sekitar` tidak dirender

### Requirement: Lokasi sekitar tidak memblokir halaman

Pengambilan tempat sekitar SHALL di-cache dan SHALL NOT membuat halaman detail gagal tampil. Ketika penyedia tidak tersedia, permintaan gagal, atau kunci API tidak dikonfigurasi, section SHALL disembunyikan dan bagian lain halaman tetap tampil.

#### Scenario: Penyedia gagal

- **WHEN** permintaan ke penyedia Places gagal atau melewati batas waktu
- **THEN** halaman detail tetap tampil tanpa section `Lokasi sekitar`

#### Scenario: Hasil dibatasi jumlahnya

- **WHEN** penyedia mengembalikan lebih dari tiga kandidat tempat
- **THEN** halaman hanya menampilkan tiga tempat dan permintaan tidak diulang untuk setiap kunjungan selama cache berlaku

### Requirement: Koordinat berbeda memakai data sekitar berbeda

Cache tempat sekitar SHALL terikat pada koordinat kost, sehingga perpindahan titik kost menghasilkan pengambilan data baru dan kost lain tidak memakai hasil cache kost sebelumnya.

#### Scenario: Kost berbeda tidak berbagi cache

- **WHEN** dua kost dengan koordinat berbeda dibuka
- **THEN** masing-masing memakai hasil pengambilan tempat sekitar untuk koordinatnya sendiri
