# owner/kost-management Specification

## Purpose

Mengatur pengelolaan kost oleh Pemilik Kost setelah pengajuan: mengubah bidang tertentu, menonaktifkan dan mengaktifkan kembali, menghapus atau mengajukan permintaan hapus, serta memperbaiki dan mengajukan ulang kost yang ditolak.

## Requirements

### Requirement: Pengelolaan kost hanya untuk Pemilik Kost pemiliknya

Sistem SHALL hanya mengizinkan Pemilik Kost aktif dan terverifikasi mengubah, menonaktifkan, menghapus, atau mengajukan ulang kost miliknya sendiri. Kost milik pemilik lain dan peran selain Pemilik Kost SHALL ditolak dengan status 403.

#### Scenario: Pemilik mengubah kostnya

- **WHEN** Pemilik Kost terverifikasi membuka formulir ubah kost miliknya
- **THEN** formulir tampil berisi data kost tersebut

#### Scenario: Kost milik pemilik lain ditolak

- **WHEN** Pemilik Kost membuka formulir ubah atau mengirim perubahan untuk kost milik pemilik lain
- **THEN** permintaan dijawab dengan status 403

#### Scenario: Peran lain ditolak

- **WHEN** Customer atau Admin mengirim permintaan pengelolaan kost
- **THEN** permintaan dijawab dengan status 403

### Requirement: Hanya bidang tertentu yang dapat diubah

Perubahan kost SHALL hanya menerima nama, tipe, deskripsi, fasilitas umum, peraturan kost, dan foto. Alamat, kota, lintang, dan bujur SHALL NOT berubah walaupun dikirim pada permintaan, dan nilai yang tersimpan tetap nilai sebelumnya.

#### Scenario: Bidang terbatas tersimpan

- **WHEN** Pemilik Kost mengirim nama, tipe, deskripsi, fasilitas, peraturan, dan foto baru
- **THEN** seluruh perubahan itu tersimpan pada kost

#### Scenario: Alamat dan koordinat diabaikan

- **WHEN** Pemilik Kost mengirim alamat, kota, atau koordinat berbeda
- **THEN** kolom tersebut tidak berubah dan tidak menimbulkan galat

#### Scenario: Nama kosong ditolak

- **WHEN** Pemilik Kost mengirim perubahan dengan nama kosong
- **THEN** permintaan ditolak dan pesan galat tampil pada kolom nama

### Requirement: Foto kost setelah perubahan tetap memiliki satu foto utama

Perubahan foto SHALL menerima penambahan, penghapusan, dan penetapan foto utama. Kost SHALL tetap memiliki paling sedikit satu foto setelah perubahan, dan tepat satu foto ditandai utama.

#### Scenario: Foto lama dihapus

- **WHEN** Pemilik Kost menghapus satu dari tiga foto dan menyimpan
- **THEN** foto itu hilang dan dua foto tersisa tetap tampil

#### Scenario: Semua foto dihapus ditolak

- **WHEN** Pemilik Kost menghapus seluruh foto yang ada
- **THEN** permintaan ditolak dan foto lama tetap tersimpan

#### Scenario: Foto utama dipindahkan

- **WHEN** Pemilik Kost menetapkan foto kedua sebagai foto utama
- **THEN** hanya foto kedua bertanda utama dan foto sebelumnya tidak lagi utama

### Requirement: Dokumen izin hanya dapat diganti saat kost ditolak

Unggah ulang dokumen izin SHALL hanya diterima ketika status kost `ditolak`. Pada status lain, permintaan yang menyertakan dokumen SHALL diabaikan tanpa mengubah dokumen yang tersimpan.

#### Scenario: Kost ditolak memperbaiki dokumen

- **WHEN** Pemilik Kost mengunggah ulang surat pernyataan pada kost berstatus `ditolak`
- **THEN** dokumen lama diganti dan berkas lama dihapus dari penyimpanan

#### Scenario: Kost disetujui tidak dapat mengganti dokumen

- **WHEN** Pemilik Kost mengirim dokumen baru pada kost berstatus `disetujui`
- **THEN** dokumen lama tetap tersimpan dan tidak ada berkas baru yang dicatat

### Requirement: Perubahan kost berlaku langsung tanpa verifikasi ulang

Penyimpanan perubahan pada kost berstatus `disetujui` SHALL langsung berlaku, termasuk pada tampilan publik, tanpa mengubah status verifikasi.

#### Scenario: Nama kost disetujui berubah publik

- **WHEN** Pemilik Kost mengubah nama kost berstatus `disetujui`
- **THEN** nama baru tampil pada katalog publik dan status tetap `disetujui`

#### Scenario: Perubahan pada kost menunggu verifikasi

- **WHEN** Pemilik Kost mengubah foto kost berstatus `menunggu_verifikasi`
- **THEN** perubahan tersimpan dan status tetap `menunggu_verifikasi`

### Requirement: Kost dapat dinonaktifkan dan diaktifkan kembali

Pemilik Kost SHALL dapat mengubah status `disetujui` menjadi `nonaktif` dan sebaliknya. Transisi ini SHALL NOT berlaku untuk kost berstatus `ditangguhkan`, `menunggu_verifikasi`, atau `ditolak`.

#### Scenario: Kost disetujui dinonaktifkan

- **WHEN** Pemilik Kost menonaktifkan kost berstatus `disetujui`
- **THEN** status berubah menjadi `nonaktif` dan kost hilang dari katalog publik

#### Scenario: Kost nonaktif diaktifkan

- **WHEN** Pemilik Kost mengaktifkan kembali kost berstatus `nonaktif`
- **THEN** status berubah menjadi `disetujui` dan kost tampil kembali di katalog publik

#### Scenario: Kost ditangguhkan tidak dapat diaktifkan

- **WHEN** Pemilik Kost mengaktifkan kost berstatus `ditangguhkan`
- **THEN** permintaan ditolak dan status tetap `ditangguhkan`

### Requirement: Kost belum terverifikasi dihapus langsung

Pemilik Kost SHALL dapat menghapus kost berstatus `menunggu_verifikasi`, `ditolak`, atau `nonaktif` secara langsung. Penghapusan SHALL menghilangkan kost sekaligus foto, tipe kamar, dokumen, fasilitas, dan peraturannya, serta berkas foto dan dokumennya.

#### Scenario: Kost ditolak dihapus langsung

- **WHEN** Pemilik Kost menghapus kost berstatus `ditolak`
- **THEN** kost dan seluruh data turunannya tidak lagi tersimpan atau tampil

#### Scenario: Berkas ikut terhapus

- **WHEN** kost yang memiliki foto dan dokumen dihapus
- **THEN** berkas foto dan dokumennya tidak lagi tersedia pada penyimpanan

#### Scenario: Tipe kamar ikut terhapus

- **WHEN** kost yang memiliki tiga tipe kamar dihapus
- **THEN** ketiga tipe kamar tersebut tidak lagi tersimpan

### Requirement: Kost terverifikasi hanya dihapus lewat permintaan Admin

Kost berstatus `disetujui` atau `ditangguhkan` SHALL NOT dapat dihapus langsung. Pemilik Kost SHALL mengajukan permintaan hapus beserta alasan opsional, dan penghapusan baru terjadi setelah Admin menyetujuinya.

#### Scenario: Hapus langsung ditolak

- **WHEN** Pemilik Kost mengirim permintaan hapus langsung untuk kost berstatus `disetujui`
- **THEN** permintaan ditolak dan kost tetap ada

#### Scenario: Permintaan hapus tercatat

- **WHEN** Pemilik Kost mengajukan permintaan hapus pada kost berstatus `disetujui` dengan alasan
- **THEN** permintaan tercatat pada kost dan menunggu keputusan Admin

#### Scenario: Kost ditangguhkan juga lewat permintaan

- **WHEN** Pemilik Kost mengajukan permintaan hapus pada kost berstatus `ditangguhkan`
- **THEN** permintaan tercatat dan menunggu keputusan Admin

### Requirement: Kost dibekukan selama permintaan hapus menunggu

Selama permintaan hapus belum diputuskan, kost SHALL NOT dapat diubah, dinonaktifkan, diaktifkan, diajukan ulang, atau dimintakan hapus lagi. Seluruh tipe kamar belum terhapus pada kost tersebut SHALL dibekukan berstatus `ditangguhkan` dengan status sebelumnya disimpan, dan pengelolaan tipe kamar SHALL ditolak. Pemilik Kost SHALL dapat membatalkan permintaan tersebut, dan pembatalan SHALL mengembalikan setiap tipe kamar ke status sebelumnya.

#### Scenario: Ubah kost ditolak saat menunggu

- **WHEN** Pemilik Kost mengirim perubahan pada kost yang permintaan hapusnya menunggu
- **THEN** perubahan ditolak dan data kost tidak berubah

#### Scenario: Permintaan kedua ditolak

- **WHEN** Pemilik Kost mengajukan permintaan hapus kedua pada kost yang sama
- **THEN** permintaan ditolak dan permintaan pertama tetap berlaku

#### Scenario: Permintaan dibatalkan pemilik

- **WHEN** Pemilik Kost membatalkan permintaan hapusnya
- **THEN** penanda permintaan hilang, setiap tipe kamar kembali ke status sebelumnya, dan kost dapat dikelola kembali

#### Scenario: Tipe kamar dibekukan saat menunggu

- **WHEN** Pemilik Kost mengajukan permintaan hapus
- **THEN** seluruh tipe kamar kost tersebut berstatus `ditangguhkan` dan tidak dapat ditambah, diubah, dihapus, atau diubah statusnya sampai permintaan diputuskan

### Requirement: Kost ditolak dapat diperbaiki lalu diajukan ulang

Pemilik Kost SHALL dapat mengajukan ulang kost berstatus `ditolak` setelah memperbaikinya. Pengajuan ulang SHALL mengubah status menjadi `menunggu_verifikasi` dan mengosongkan `status_reason`, `reviewed_by`, serta `reviewed_at`.

#### Scenario: Ajukan ulang mengembalikan ke antrean

- **WHEN** Pemilik Kost mengajukan ulang kost berstatus `ditolak`
- **THEN** status berubah menjadi `menunggu_verifikasi` dan alasan penolakan lama kosong

#### Scenario: Ajukan ulang status lain ditolak

- **WHEN** Pemilik Kost mengajukan ulang kost berstatus `disetujui`
- **THEN** permintaan ditolak dan status tidak berubah

#### Scenario: Ajukan ulang saat menunggu hapus ditolak

- **WHEN** Pemilik Kost mengajukan ulang kost yang permintaan hapusnya menunggu
- **THEN** permintaan ditolak dan status tetap

### Requirement: Penyimpanan perubahan bersifat atomik

Perubahan kost, foto, dokumen, fasilitas, dan peraturan SHALL berhasil seluruhnya atau tidak sama sekali. Bila salah satu langkah gagal, SHALL NOT ada perubahan baris maupun berkas baru yang tersisa.

#### Scenario: Kegagalan basis data tidak menyisakan berkas

- **WHEN** penyimpanan baris gagal setelah berkas foto baru ditulis
- **THEN** berkas baru dihapus dan perubahan baris dibatalkan

#### Scenario: Kegagalan tidak menghapus berkas lama

- **WHEN** perubahan gagal setelah foto lama dijadwalkan dihapus
- **THEN** berkas foto lama tetap tersimpan
