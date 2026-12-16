# Spec Delta

## MODIFIED Requirements

### Requirement: Admin mengelola master data

Admin SHALL dapat menambah, mengubah, dan menghapus baris `facilities` dan `rules` melalui halaman pengelolaan master data. Penghapusan SHALL ditolak selama baris tersebut masih dipakai pada kost atau tipe kamar mana pun. Mengubah `scope` sebuah fasilitas atau aturan SHALL ditolak selama baris itu masih dipakai, karena relasi yang ada berada di ruang lingkup lama. Baris `specifications` SHALL dikelola melalui seeder atau kode dan SHALL NOT memiliki halaman pengelolaan admin.

#### Scenario: Master yang masih dipakai tidak dapat dihapus

- **WHEN** Admin menghapus fasilitas yang masih dirujuk `kost_facilities` atau `room_type_facilities`
- **THEN** penghapusan ditolak dan nama kost serta tipe kamar pemakainya ditampilkan

#### Scenario: Aturan yang masih dipakai tidak dapat dihapus

- **WHEN** Admin menghapus aturan yang masih dirujuk `kost_rules` atau `room_type_rules`
- **THEN** penghapusan ditolak dan nama aturan beserta pemakainya ditampilkan

#### Scenario: Ruang lingkup fasilitas yang masih dipakai tidak dapat diubah

- **WHEN** Admin mengubah `scope` fasilitas yang masih dirujuk `kost_facilities` atau `room_type_facilities`
- **THEN** penyimpanan ditolak dan nama fasilitas beserta pemakainya ditampilkan

#### Scenario: Ruang lingkup fasilitas tanpa pemakai dapat diubah

- **WHEN** Admin mengubah `scope` fasilitas yang tidak dirujuk kost maupun tipe kamar mana pun
- **THEN** perubahan tersimpan

#### Scenario: Ruang lingkup aturan yang masih dipakai tidak dapat diubah

- **WHEN** Admin mengubah `scope` aturan yang masih dirujuk `kost_rules` atau `room_type_rules`
- **THEN** penyimpanan ditolak dan nama aturan beserta pemakainya ditampilkan

#### Scenario: Ruang lingkup aturan tanpa pemakai dapat diubah

- **WHEN** Admin mengubah `scope` aturan yang tidak dirujuk kost maupun tipe kamar mana pun
- **THEN** perubahan tersimpan

#### Scenario: Perubahan nama master berlaku pada semua pemakai

- **WHEN** Admin mengubah `name` sebuah aturan
- **THEN** seluruh kost dan tipe kamar yang memilih aturan tersebut menampilkan nama baru

#### Scenario: Selain Admin tidak dapat mengubah master

- **WHEN** pengguna berperan Customer atau Pemilik Kost membuka halaman pengelolaan master data
- **THEN** akses ditolak
