<?php

namespace Database\Seeders\DemoData;

/**
 * Data teks dan angka distribusi data demo.
 *
 * Yang disimpan di sini hanya sumber (nama, deskripsi, jumlah), bukan 700
 * baris kost: seluruh baris dihasilkan seeder dari angka di kelas ini dan
 * indeks baris deterministik, supaya berkasnya tetap bisa ditinjau sekali
 * duduk.
 */
final class KostTemplate
{
    // ---- Volume ----

    public const OWNER_COUNT = 500;

    public const KOST_COUNT = 700;

    public const ROOM_TYPE_COUNT = 1500;

    /** Jumlah akun pemilik yang dinonaktifkan (kostnya tetap `disetujui`). */
    public const INACTIVE_OWNER_COUNT = 8;

    /** Jumlah kost terhapus lunak, bagian dari KOST_COUNT. */
    public const SOFT_DELETED_KOST_COUNT = 5;

    /** Jumlah tipe kamar berstatus `nonaktif`. */
    public const INACTIVE_ROOM_TYPE_COUNT = 120;

    /**
     * Distribusi kost per kota. Jumlahnya 700, sejalan dengan KOST_COUNT.
     *
     * @return array<string, int>
     */
    public static function cityDistribution(): array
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
     * Distribusi status kost. Jumlahnya 700, dengan 5 di antaranya terhapus
     * lunak dan tetap berstatus `disetujui`.
     *
     * @return array<string, int>
     */
    public static function statusDistribution(): array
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
     * Jumlah tipe kamar per kost: 600 kost dua tipe, 100 kost tiga tipe.
     *
     * @return array{2: int, 3: int}
     */
    public static function roomTypesPerKost(): array
    {
        return [2 => 600, 3 => 100];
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
