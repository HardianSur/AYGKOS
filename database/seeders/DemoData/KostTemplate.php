<?php

namespace Database\Seeders\DemoData;

/**
 * Data teks dan angka distribusi data demo.
 *
 * Yang disimpan di sini hanya sumber (nama, deskripsi, jumlah), bukan
 * ratusan baris kost: seluruh baris dihasilkan seeder dari angka di kelas
 * ini dan indeks baris deterministik, supaya berkasnya tetap bisa ditinjau
 * sekali duduk.
 */
final class KostTemplate
{
    // ---- Volume pengguna ----

    public const SUPER_ADMIN_COUNT = 1;

    public const ADMIN_COUNT = 10;

    public const CUSTOMER_COUNT = 1000;

    public const OWNER_COUNT = 300;

    /** Jumlah akun admin yang dinonaktifkan. */
    public const INACTIVE_ADMIN_COUNT = 1;

    /** Jumlah akun customer yang dinonaktifkan. */
    public const INACTIVE_CUSTOMER_COUNT = 20;

    /**
     * Jumlah akun pemilik yang dinonaktifkan.
     *
     * Pemilik nonaktif menempati indeks tepat sebelum batas kost, yaitu
     * 240..249, sehingga setiap pemilik nonaktif tetap memiliki satu kost
     * berstatus `disetujui` untuk memperagakan kost yang hilang dari publik.
     */
    public const INACTIVE_OWNER_COUNT = 10;

    // ---- Volume kost ----

    public const KOST_COUNT = 250;

    public const ROOM_TYPE_COUNT = 400;

    /** Jumlah kost terhapus lunak, bagian dari KOST_COUNT. */
    public const SOFT_DELETED_KOST_COUNT = 3;

    /** Indeks kost pertama yang dihapus lunak, tepat sebelum antrean verifikasi. */
    public const SOFT_DELETED_KOST_START = 207;

    /** Jumlah tipe kamar berstatus `nonaktif`. */
    public const INACTIVE_ROOM_TYPE_COUNT = 30;

    /** Jumlah tipe kamar terhapus lunak, dipakai baris favorit. */
    public const SOFT_DELETED_ROOM_TYPE_COUNT = 5;

    /** Indeks kost pertama yang tipe kamarnya dihapus lunak (pemilik aktif). */
    public const SOFT_DELETED_ROOM_TYPE_START = 200;

    /** Jumlah customer pertama yang menerima favorit contoh. */
    public const FAVORITE_CUSTOMER_COUNT = 5;

    /**
     * Distribusi kost per kota. Jumlahnya 250, sejalan dengan KOST_COUNT.
     *
     * @return array<string, int>
     */
    public static function cityDistribution(): array
    {
        return [
            'Bandung' => 70,
            'Jakarta' => 55,
            'Surabaya' => 35,
            'Yogyakarta' => 30,
            'Bekasi' => 25,
            'Semarang' => 15,
            'Medan' => 10,
            'Denpasar' => 6,
            'Jatinangor' => 4,
        ];
    }

    /**
     * Distribusi status kost. Jumlahnya 250, dengan 3 di antaranya terhapus
     * lunak dan tetap berstatus `disetujui`.
     *
     * @return array<string, int>
     */
    public static function statusDistribution(): array
    {
        return [
            'disetujui' => 220,
            'menunggu_verifikasi' => 12,
            'nonaktif' => 8,
            'ditolak' => 6,
            'ditangguhkan' => 4,
        ];
    }

    /**
     * Jumlah tipe kamar per kost: 100 kost satu tipe, 150 kost dua tipe.
     *
     * @return array{1: int, 2: int}
     */
    public static function roomTypesPerKost(): array
    {
        return [1 => 100, 2 => 150];
    }

    /**
     * Nama kost. Dipilih bergiliran menurut indeks baris sehingga tersebar
     * merata tanpa `rand()` global.
     *
     * @return list<string>
     */
    public static function namePrefixes(): array
    {
        return [
            'Kost', 'Kost Putra', 'Kost Putri', 'Kost Exclusive', 'Kost Griya',
            'Kost Mawar', 'Kost Melati', 'Kost Anggrek', 'Kost Sejahtera', 'Kost Nyaman',
            'Kost Harmoni', 'Kost Asri', 'Kost Bersih', 'Kost Aman', 'Kost Hijau',
            'Kost Sakura', 'Kost Lavender', 'Kost Cendana', 'Kost Kenanga', 'Kost Dahlia',
        ];
    }

    /**
     * Kata penutup nama kost supaya setiap nama unik per pemilik.
     *
     * @return list<string>
     */
    public static function nameSuffixes(): array
    {
        return [
            'Residence', 'Homestay', 'House', 'Living', 'Stay',
            'Syariah', 'Board', 'Lodge', 'Villa', 'Inn',
        ];
    }

    /**
     * Deskripsi kost yang dipilih bergiliran menurut indeks baris.
     *
     * @return list<string>
     */
    public static function descriptions(): array
    {
        return [
            'Kost nyaman dengan akses jalan utama, cocok untuk mahasiswa dan pekerja. Lokasi dekat kampus, minimarket, dan halte transportasi.',
            'Kamar bersih dan tenang di lingkungan yang aman. Fasilitas lengkap dengan harga terjangkau, siap huni kapan saja.',
            'Hunian strategis dekat pusat kota dengan akses transportasi mudah. Cocok untuk yang butuh mobilitas tinggi setiap hari.',
            'Kost dengan fasilitas modern dan suasana kekeluargaan. Parkir luas, lingungan tertib, dan pengelolaan yang ramah.',
            'Pilihan pas untuk mahasiswa dengan akses dekat kampus dan tempat makan. Wifi kencang dan listrik stabil sepanjang hari.',
        ];
    }

    /**
     * Tipe kost yang diizinkan skema.
     *
     * @return list<string>
     */
    public static function kostTypes(): array
    {
        return ['putra', 'putri', 'campur'];
    }

    /**
     * Nama tipe kamar. Diberi akhiran nomor saat dipakai supaya unik per kost.
     *
     * @return list<string>
     */
    public static function roomTypeNames(): array
    {
        return [
            'Kamar Standar',
            'Kamar AC',
            'Kamar Mandi Dalam',
            'Kamar Premium',
        ];
    }
}
