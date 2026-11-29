<?php

namespace Database\Seeders\DemoData;

/**
 * Titik jangkar nyata untuk setiap kota demo.
 *
 * Koordinat diambil dari hasil geocode kecamatan/landmark (OpenStreetMap).
 * Seeder menggeser setiap kost 150-350 m dari jangkar terdekat secara
 * deterministik, sehingga alamat pada kolom `address` tetap menyebut jalan
 * yang benar untuk koordinatnya. Jangan mengubah urutan kunci: indeks baris
 * kost memakai urutan ini.
 */
final class CityAnchors
{
    /**
     * Jangkar per kota, dibatasi kota yang tampil pada halaman landing.
     *
     * @return array<string, list<array{lat: float, lon: float, street: string, district: string}>>
     */
    public static function all(): array
    {
        return [
            'Bandung' => [
                ['lat' => -6.875007, 'lon' => 107.615952, 'street' => 'Jalan Ir. H. Juanda', 'district' => 'Dago'],
                ['lat' => -6.864313, 'lon' => 107.594223, 'street' => 'Jalan Setiabudi', 'district' => 'Setiabudi'],
                ['lat' => -6.884212, 'lon' => 107.604709, 'street' => 'Jalan Cihampelas', 'district' => 'Cihampelas'],
                ['lat' => -6.943650, 'lon' => 107.628787, 'street' => 'Jalan Buah Batu', 'district' => 'Buah Batu'],
            ],
            'Jakarta' => [
                ['lat' => -6.261110, 'lon' => 106.815326, 'street' => 'Jalan Kemang Raya', 'district' => 'Kemang'],
                ['lat' => -6.226397, 'lon' => 106.858438, 'street' => 'Jalan Tebet Barat Dalam', 'district' => 'Tebet'],
                ['lat' => -6.159937, 'lon' => 106.902482, 'street' => 'Jalan Boulevard Raya', 'district' => 'Kelapa Gading'],
                ['lat' => -6.289798, 'lon' => 106.796926, 'street' => 'Jalan Cilandak KKO', 'district' => 'Cilandak'],
            ],
            'Surabaya' => [
                ['lat' => -7.279294, 'lon' => 112.756664, 'street' => 'Jalan Gubeng Kertajaya', 'district' => 'Gubeng'],
                ['lat' => -7.319732, 'lon' => 112.790536, 'street' => 'Jalan Rungkut Asri', 'district' => 'Rungkut'],
                ['lat' => -7.302055, 'lon' => 112.739222, 'street' => 'Jalan Wonokromo', 'district' => 'Wonokromo'],
                ['lat' => -7.255147, 'lon' => 112.674021, 'street' => 'Jalan Tandes Lor', 'district' => 'Tandes'],
            ],
            'Yogyakarta' => [
                ['lat' => -7.758121, 'lon' => 110.393756, 'street' => 'Jalan Kaliurang', 'district' => 'Depok'],
                ['lat' => -7.769048, 'lon' => 110.410001, 'street' => 'Jalan Seturan Raya', 'district' => 'Seturan'],
                ['lat' => -7.785886, 'lon' => 110.374231, 'street' => 'Jalan Suroto', 'district' => 'Kotabaru'],
                ['lat' => -7.758232, 'lon' => 110.372737, 'street' => 'Jalan Magelang', 'district' => 'Sinduadi'],
            ],
            'Bekasi' => [
                ['lat' => -6.187833, 'lon' => 106.975818, 'street' => 'Jalan Harapan Indah Boulevard', 'district' => 'Harapan Indah'],
                ['lat' => -6.305498, 'lon' => 106.952339, 'street' => 'Jalan Jatiasih Raya', 'district' => 'Jatiasih'],
                ['lat' => -6.283935, 'lon' => 106.911826, 'street' => 'Jalan Raya Pondok Gede', 'district' => 'Pondok Gede'],
                ['lat' => -6.272486, 'lon' => 106.927393, 'street' => 'Jalan Jatiwaringin Raya', 'district' => 'Jatiwaringin'],
            ],
            'Semarang' => [
                ['lat' => -7.060145, 'lon' => 110.446601, 'street' => 'Jalan Prof. Soedarto', 'district' => 'Tembalang'],
                ['lat' => -7.060668, 'lon' => 110.418927, 'street' => 'Jalan Banyumanik', 'district' => 'Banyumanik'],
                ['lat' => -7.001188, 'lon' => 110.476062, 'street' => 'Jalan Majapahit', 'district' => 'Pedurungan'],
                ['lat' => -6.998115, 'lon' => 110.350615, 'street' => 'Jalan Prof. Hamka', 'district' => 'Ngaliyan'],
            ],
            'Medan' => [
                ['lat' => 3.555442, 'lon' => 98.661253, 'street' => 'Jalan Jamin Ginting', 'district' => 'Padang Bulan'],
                ['lat' => 3.558416, 'lon' => 98.644249, 'street' => 'Jalan Setiabudi', 'district' => 'Setiabudi'],
                ['lat' => 3.613437, 'lon' => 98.645413, 'street' => 'Jalan Veteran', 'district' => 'Helvetia'],
                ['lat' => 3.579030, 'lon' => 98.621681, 'street' => 'Jalan Sunggal', 'district' => 'Sunggal'],
            ],
            'Denpasar' => [
                ['lat' => -8.686059, 'lon' => 115.239216, 'street' => 'Jalan Raya Puputan', 'district' => 'Renon'],
                ['lat' => -8.669175, 'lon' => 115.214998, 'street' => 'Jalan Teuku Umar', 'district' => 'Teuku Umar'],
                ['lat' => -8.632744, 'lon' => 115.200533, 'street' => 'Jalan Cokroaminoto', 'district' => 'Ubung'],
                ['lat' => -8.702958, 'lon' => 115.220376, 'street' => 'Jalan Sesetan', 'district' => 'Sesetan'],
            ],
            'Jatinangor' => [
                ['lat' => -6.934272, 'lon' => 107.772307, 'street' => 'Jalan Raya Jatinangor', 'district' => 'Jatinangor'],
                ['lat' => -6.941193, 'lon' => 107.743456, 'street' => 'Jalan Raya Cileunyi', 'district' => 'Cileunyi'],
                ['lat' => -6.933531, 'lon' => 107.773330, 'street' => 'Jalan Raya Sayang', 'district' => 'Sayang'],
                ['lat' => -6.932299, 'lon' => 107.766421, 'street' => 'Jalan Cibeusi', 'district' => 'Cibeusi'],
            ],
        ];
    }

    /**
     * Sebelas titik permukiman nyata dalam radius 1 km dari Satu University
     * (Jalan BKR, Ancol, Regol, Kota Bandung). Semua titik hasil
     * reverse-geocode dan berjarak 276-560 m dari pusat kampus.
     *
     * @return list<array{lat: float, lon: float, street: string, district: string}>
     */
    public static function cluster(): array
    {
        return [
            ['lat' => -6.9372120, 'lon' => 107.6129112, 'street' => 'Jalan Sritunggal', 'district' => 'Cigereleng'],
            ['lat' => -6.9361341, 'lon' => 107.6179789, 'street' => 'Jalan Pasirluyu', 'district' => 'Pasirluyu'],
            ['lat' => -6.9397273, 'lon' => 107.6201507, 'street' => 'Jalan Pasirluyu', 'district' => 'Pasirluyu'],
            ['lat' => -6.9417934, 'lon' => 107.6152641, 'street' => 'Jalan Srimolek', 'district' => 'Ancol'],
            ['lat' => -6.9406256, 'lon' => 107.6116443, 'street' => 'Jalan Kembar Baru Selatan I', 'district' => 'Cigereleng'],
            ['lat' => -6.9377510, 'lon' => 107.6187028, 'street' => 'Jalan BKR', 'district' => 'Pasirluyu'],
            ['lat' => -6.9429612, 'lon' => 107.6171644, 'street' => 'Jalan Pasir Salam III', 'district' => 'Ancol'],
            ['lat' => -6.9345171, 'lon' => 107.6136352, 'street' => 'Jalan Mochammad Iwan', 'district' => 'Ancol'],
            ['lat' => -6.9348764, 'lon' => 107.6210557, 'street' => 'Jalan Buah Batu', 'district' => 'Cijagra'],
            ['lat' => -6.9334391, 'lon' => 107.6158070, 'street' => 'Jalan Ancol Timur III', 'district' => 'Ancol'],
            ['lat' => -6.9412544, 'lon' => 107.6194268, 'street' => 'Jalan Pasirluyu', 'district' => 'Pasirluyu'],
        ];
    }

    /**
     * Pusat kampus Satu University sebagai titik acuan klaster.
     *
     * @return array{lat: float, lon: float}
     */
    public static function clusterCenter(): array
    {
        return ['lat' => -6.93829, 'lon' => 107.61635];
    }
}
