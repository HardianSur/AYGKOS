# Design

## Keputusan

### Spesifikasi tetap master tertutup, bukan dihapus

Menghapus FR-ADM-MST-03 hanya menghapus kewajiban halaman admin. Data `specifications` tetap dipakai: `Specification` model, `specifications` dan `room_type_specifications` migration, `SpecificationSeeder`, dan isian nilai spesifikasi pada form tipe kamar Pemilik Kost serta halaman detail publik. Perubahan kebutuhan spesifikasi dilakukan lewat seeder/kode, sama seperti peran dan data referensi lain.

### Laporan dilebur ke FR-DSH-02 tanpa teks baru

Pemetaan isi diperiksa satu per satu terhadap teks FR-DSH-02 versi V011:

| FR-ADM-REP | Isi | Padanan di FR-DSH-02 |
|---|---|---|
| REP-01 | Jumlah kost per status | Ringkasan kost per status verifikasi |
| REP-01 | Kamar tersedia dari tipe kamar aktif | Penjumlahan `available_rooms` tipe kamar aktif, snapshot saat halaman dimuat |
| REP-01 | Pengguna per peran dari tabel peran | Ringkasan pengguna per peran dari tabel peran |
| REP-01 | Aduan per status | Ringkasan aduan per status (ditambah per kategori) |
| REP-02 | Filter periode waktu | Setiap chart dapat disaring sendiri menurut rentang tanggal, kamar tersedia tetap snapshot |

Karena seluruh isi sudah tercakup, teks FR-DSH-02 tidak diubah. Penghapusan dua kode REP dicatat pada baris V012 di `release.md` sebagai peleburan ke FR-DSH-02, bukan penghapusan fitur.

### Penomoran FR

Kode yang dihapus tidak dipakai ulang. Total FR turun dari 67 menjadi 64, dan penyebutan total pada dokumen (antara lain ROADMAP) diselaraskan. Versi naik minor V011 ke V012 karena isi requirement berubah, mengikuti pola versi sebelumnya.

### Purpose pada main spec

Sinkronisasi OpenSpec mempertahankan `## Purpose` main spec apa adanya, tetapi Purpose `domain/master-data` menyebut spesifikasi "dikelola Admin". Pada implementasi change ini, kalimat Purpose diselaraskan langsung di main spec menjadi pengelolaan fasilitas dan aturan oleh Admin dengan spesifikasi sebagai master tertutup. Delta spec hanya membawa perubahan requirement.

## Risiko

- FR lain atau dokumen yang masih merujuk FR-ADM-MST-03/REP akan menggantung. Mitigasi: pencarian seluruh repo sebelum penghapusan dan sesudahnya.
- Pembaca lama mengira fitur spesifikasi hilang. Mitigasi: catatan peleburan pada `release.md` dan kalimat eksplisit pada proposal bahwa entitas dan penggunaannya tetap.
