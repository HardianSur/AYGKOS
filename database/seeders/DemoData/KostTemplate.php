<?php

namespace Database\Seeders\DemoData;

/**
 * Data statis dan angka distribusi seeder data demo.
 *
 * Yang di-hardcode hanya sumber data (nama, jalan, angka), bukan 700 baris
 * kost: baris dibangkitkan dari angka di kelas ini plus indeks baris yang
 * deterministik. Ubah angka di sini bila komposisi data demo perlu berubah.
 */
final class KostTemplate
{
    /** Jumlah akun Pemilik Kost demo. */
    public const OWNERS = 500;

    /** Jumlah kost demo. */
    public const KOSTS = 700;

    /** Jumlah tipe kamar demo. */
    public const ROOM_TYPES = 1500;

    /** Domain surel penanda seluruh akun demo. */
    public const EMAIL_DOMAIN = '@demo.aygkos.test';

    /** Pemilik Kost demo yang dinonaktifkan; kostnya tetap disetujui. */
    public const INACTIVE_OWNERS = 8;

    /** Kost disetujui yang dihapus lunak. */
    public const TRASHED_KOSTS = 5;

    /** Tipe kamar berstatus nonaktif. */
    public const INACTIVE_ROOM_TYPES = 120;

    /** Kost yang mendapat tiga tipe kamar; sisanya dua. */
    public const KOSTS_WITH_THREE_ROOM_TYPES = 100;

    /** Berkas foto demo pada penyimpanan publik. */
    public const PHOTO_DIRECTORY = 'kosts/demo';

    /** Berkas dokumen izin demo pada penyimpanan privat. */
    public const DOCUMENT_PATH = 'kost-documents/seederdoc.pdf';

    /** Direktori aset sumber di dalam repositori. */
    public const ASSET_DIRECTORY = 'database/seeders/assets';

    /** Varian tipe kost yang dipakai bergiliran. */
    public const KOST_TYPES = ['putra', 'putri', 'campur'];

    /**
     * Jumlah kost per kota. Hanya kota yang tampil di halaman landing.
     *
     * @return array<string, int>
     */
    public static function cityCounts(): array
    {
        return [
            'Bandung' => 180,
            'Jakarta' => 150,
            'Surabaya' => 90,
            'Yogyakarta' => 80,
            'Bekasi' => 60,
            'Semarang' => 50,
            'Medan' => 40,
            'Denpasar' => 30,
            'Jatinangor' => 20,
        ];
    }

    /**
     * Distribusi status kost. Lima baris pertama yang berstatus disetujui
     * dihapus lunak, sehingga jumlah baris tetap 700.
     *
     * @return array<string, int>
     */
    public static function statusCounts(): array
    {
        return [
            'disetujui' => 620,
            'menunggu_verifikasi' => 40,
            'nonaktif' => 20,
            'ditolak' => 12,
            'ditangguhkan' => 8,
        ];
    }

    /**
     * Alasan penolakan atau penangguhan, dipilih bergiliran.
     *
     * @return array<string, list<string>>
     */
    public static function statusReasons(): array
    {
        return [
            'ditolak' => [
                'Dokumen NIB tidak terbaca sehingga izin usaha tidak dapat dipastikan.',
                'Alamat pada surat pernyataan tidak sesuai dengan lokasi yang didaftarkan.',
                'Foto bangunan tidak memperlihatkan keseluruhan bangunan kost.',
            ],
            'ditangguhkan' => [
                'Ada aduan penghuni yang masih dalam pemeriksaan Admin.',
                'Pemilik belum memperbarui dokumen izin yang sudah kedaluwarsa.',
            ],
        ];
    }

    /**
     * Kata depan nama kost, dipilih bergiliran lalu diikuti nama jalan.
     *
     * @return list<string>
     */
    public static function namePrefixes(): array
    {
        return [
            'Kost', 'Griya Kost', 'Rumah Kost', 'Kost Eksklusif', 'Pondok Kost',
            'Kost Nyaman', 'Kost Asri', 'Kost Bersih', 'Kost Hemat', 'Kost Utama',
        ];
    }

    /**
     * Deskripsi kost, dipilih bergiliran. Tidak menyebut fasilitas yang tidak
     * tentu ada pada kost tersebut.
     *
     * @return list<string>
     */
    public static function descriptions(): array
    {
        return [
            'Kost dekat kampus dan jalan utama, lingkungan permukiman yang tenang.',
            'Kamar sudah dilengkapi perabot dasar, listrik dan air termasuk dalam sewa.',
            'Akses mudah ke angkutan umum, warung makan, dan minimarket dalam jarak dekat.',
            'Lingkungan berpagar dengan penerangan jalan, cocok untuk mahasiswa dan pekerja.',
            'Kost dikelola langsung oleh pemilik, perbaikan dilayani cepat.',
            'Bangunan baru, ventilasi dan pencahayaan alami di setiap kamar.',
        ];
    }

    /**
     * Cetak biru tipe kamar: nama, harga dasar, dan jumlah kamar.
     *
     * @return list<array{name: string, price: int, rooms: int}>
     */
    public static function roomTypeBlueprints(): array
    {
        return [
            ['name' => 'Kamar Standar', 'price' => 700000, 'rooms' => 6],
            ['name' => 'Kamar AC', 'price' => 950000, 'rooms' => 8],
            ['name' => 'Kamar Mandi Dalam', 'price' => 1200000, 'rooms' => 5],
            ['name' => 'Kamar Premium', 'price' => 1600000, 'rooms' => 4],
            ['name' => 'Kamar Ekonomis', 'price' => 500000, 'rooms' => 10],
            ['name' => 'Kamar VIP', 'price' => 2200000, 'rooms' => 3],
        ];
    }

    /**
     * Nama berkas foto demo pada penyimpanan publik.
     *
     * @return list<string>
     */
    public static function photoPaths(): array
    {
        $paths = [];

        for ($index = 1; $index <= 12; $index++) {
            $paths[] = self::PHOTO_DIRECTORY.'/kost-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT).'.webp';
        }

        return $paths;
    }
}
