# Spec Delta

## MODIFIED Requirements

### Requirement: Aduan menyimpan pengadu, kategori, isi, dan status penanganan

Setiap baris `complaints` SHALL menyimpan pengadu, kategori, judul, deskripsi, dan status dengan nilai awal `baru`. Kategori SHALL berupa salah satu dari `laporan_kost`, `laporan_pengguna`, `kendala_sistem`, atau `lainnya`. Status SHALL berupa salah satu dari `baru`, `diproses`, atau `selesai`. Aduan berkategori `laporan_kost` boleh merujuk satu `room_type_id` yang merupakan tipe kamar milik `kost_id`-nya; kategori lain SHALL NOT menyimpannya.

#### Scenario: Aduan baru berstatus baru

- **WHEN** sebuah aduan dibuat tanpa menyebut status
- **THEN** `status` bernilai `baru`

#### Scenario: Aduan boleh merujuk satu kost

- **WHEN** aduan berkategori `laporan_kost` dibuat dengan menyebut kost yang dilaporkan
- **THEN** `kost_id` terisi dan merujuk baris `kosts` yang ada

#### Scenario: Aduan non-kost tidak wajib menyebut kost

- **WHEN** aduan berkategori `kendala_sistem` dibuat tanpa menyebut kost
- **THEN** `kost_id` bernilai kosong dan aduan tetap tersimpan

#### Scenario: Aduan laporan_kost boleh merujuk tipe kamar

- **WHEN** aduan berkategori `laporan_kost` dibuat dengan menyebut tipe kamar milik kostnya
- **THEN** `room_type_id` terisi dan merujuk baris `room_types` milik `kost_id` tersebut

#### Scenario: Tipe kamar tidak tersimpan untuk kategori lain

- **WHEN** aduan berkategori `lainnya` dibuat dengan menyebut tipe kamar
- **THEN** `room_type_id` bernilai kosong dan aduan tetap tersimpan

### Requirement: Aduan memiliki lampiran pendukung maksimal tiga berkas

Setiap lampiran aduan SHALL berupa satu baris `complaint_attachments` yang menyimpan path berkas privat dan nama berkas asli. Satu aduan SHALL memiliki paling banyak tiga lampiran. Lampiran SHALL hanya dapat diakses oleh pengadu dan Admin yang berwenang.

#### Scenario: Aduan dengan tiga lampiran tersimpan

- **WHEN** sebuah aduan dibuat dengan tiga berkas pendukung
- **THEN** tersimpan tiga baris `complaint_attachments` yang menunjuk aduan tersebut

#### Scenario: Lampiran melebihi batas ditolak

- **WHEN** sebuah aduan mencoba melampirkan berkas keempat
- **THEN** berkas keempat ditolak dan tiga lampiran sebelumnya tetap tersimpan

#### Scenario: Menghapus aduan menghapus lampirannya

- **WHEN** sebuah aduan dihapus
- **THEN** seluruh baris `complaint_attachments` miliknya ikut terhapus

## ADDED Requirements

### Requirement: Rujukan tipe kamar pada aduan mengikuti aturan hapus kost

`complaints.room_type_id` SHALL berupa UUID yang merujuk `room_types` dan boleh kosong. Ketika baris `room_types` yang dirujuk dihapus, atau kost pemiliknya dihapus, `room_type_id` pada aduan SHALL menjadi kosong tanpa menghapus baris aduan.

#### Scenario: Tipe kamar dihapus mengosongkan rujukan

- **WHEN** baris `room_types` yang dirujuk sebuah aduan dihapus
- **THEN** `room_type_id` pada aduan menjadi kosong dan baris aduan tetap tersimpan

#### Scenario: Kost dihapus mengosongkan rujukan kost dan tipe kamar

- **WHEN** kost yang dirujuk sebuah aduan dihapus
- **THEN** `kost_id` dan `room_type_id` pada aduan menjadi kosong dan baris aduan tetap tersimpan