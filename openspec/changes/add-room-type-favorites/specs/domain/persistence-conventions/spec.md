# Spec Delta

## MODIFIED Requirements

### Requirement: Kebijakan timestamp ditentukan per tabel

Tabel domain yang menyimpan riwayat perubahan SHALL memiliki `created_at` dan `updated_at`. Tabel yang hanya mencatat kejadian sekali tulis (`whatsapp_verifications`, `notifications`, `favorites`) SHALL hanya memiliki `created_at` dan SHALL NOT memiliki `updated_at`. Tabel data master tanpa riwayat (`facilities`, `rules`, `specifications`, `photos`, `kost_documents`) SHALL NOT memiliki kolom timestamp apa pun. Setiap tabel yang memiliki kolom timestamp SHALL mengisi `created_at` saat baris dibuat.

#### Scenario: Tabel sekali tulis tidak mengisi updated_at

- **WHEN** sebuah baris `notifications`, `whatsapp_verifications`, atau `favorites` dibuat
- **THEN** `created_at` terisi dan tabel tersebut tidak memiliki kolom `updated_at`

#### Scenario: Tabel data master tidak memiliki kolom waktu

- **WHEN** struktur `facilities`, `rules`, `specifications`, `photos`, atau `kost_documents` diperiksa
- **THEN** tidak ditemukan kolom `created_at` maupun `updated_at`

#### Scenario: Tipe kamar menyimpan riwayat perubahan

- **WHEN** struktur `room_types` diperiksa
- **THEN** tabel memiliki `created_at`, `updated_at`, dan `deleted_at`

### Requirement: Nama tabel dan kolom mengikuti konvensi plural snake_case

Nama tabel domain SHALL berupa bentuk plural snake_case dari nama model, sehingga tidak ada model yang memerlukan penimpaan nama tabel manual. Nama kolom SHALL berupa snake_case. Nama kolom bertipe timestamp SHALL berupa `created_at`, `updated_at`, dan `deleted_at`.

#### Scenario: Nama tabel sesuai bentuk plural model

- **WHEN** model `Kost`, `RoomType`, `Facility`, `Rule`, `Specification`, `Photo`, `KostDocument`, `Complaint`, `Notification`, `WhatsappVerification`, `ComplaintAttachment`, dan `Favorite` disimpan ke basis data
- **THEN** masing-masing menulis ke tabel `kosts`, `room_types`, `facilities`, `rules`, `specifications`, `photos`, `kost_documents`, `complaints`, `notifications`, `whatsapp_verifications`, `complaint_attachments`, dan `favorites` tanpa penimpaan nama tabel

### Requirement: Keunikan data domain ditegakkan basis data

Basis data SHALL menolak email dan nomor WhatsApp pengguna yang sudah dipakai, nama peran, nama fasilitas, nama aturan, dan nama spesifikasi yang sudah ada, pasangan pivot yang sama, nama tipe kamar ganda dalam satu kost, pasangan favorit Customer dan tipe kamar yang sama, serta lebih dari satu foto utama pada satu tingkat. Nomor WhatsApp kosong SHALL boleh berulang.

#### Scenario: Nama tipe kamar ganda pada satu kost ditolak

- **WHEN** dua baris `room_types` dengan `kost_id` yang sama disimpan dengan `name` yang sama
- **THEN** basis data menolak baris kedua

#### Scenario: Nama tipe kamar sama pada kost berbeda diterima

- **WHEN** dua kost berbeda masing-masing menyimpan `room_types` bernama "AC"
- **THEN** kedua baris tersimpan

#### Scenario: Nama master ganda ditolak

- **WHEN** sebuah baris `facilities`, `rules`, atau `specifications` disimpan dengan `name` yang sudah ada pada tabelnya
- **THEN** basis data menolak baris kedua

#### Scenario: Pasangan pivot ganda ditolak

- **WHEN** pasangan yang sama disimpan dua kali pada `kost_facilities`, `kost_rules`, `room_type_facilities`, `room_type_rules`, atau `room_type_specifications`
- **THEN** basis data menolak pasangan kedua

#### Scenario: Pasangan favorit ganda ditolak

- **WHEN** pasangan `user_id` dan `room_type_id` yang sama disimpan dua kali pada `favorites`
- **THEN** basis data menolak baris kedua

#### Scenario: Dua foto utama pada satu kost ditolak

- **WHEN** dua baris `photos` dengan `kost_id` yang sama sama-sama bertanda `is_primary` dan tidak menunjuk tipe kamar disimpan
- **THEN** basis data menolak baris kedua

#### Scenario: Dua foto utama pada satu tipe kamar ditolak

- **WHEN** dua baris `photos` dengan `room_type_id` yang sama sama-sama bertanda `is_primary` disimpan
- **THEN** basis data menolak baris kedua

#### Scenario: Banyak akun tanpa nomor WhatsApp tetap tersimpan

- **WHEN** lebih dari satu baris `users` disimpan tanpa `whatsapp_number`
- **THEN** seluruh baris tersimpan tanpa melanggar aturan unik
