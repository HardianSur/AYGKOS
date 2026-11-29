<?php

namespace Database\Seeders;

use App\Models\Kost;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoData\CityAnchors;
use Database\Seeders\DemoData\KostTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Mengisi basis data dengan data demo bervolume besar.
 *
 * Tidak dirangkai ke DatabaseSeeder: panggil eksplisit dengan
 * `php artisan db:seed --class=DemoDataSeeder`. Aman dijalankan berulang
 * karena seluruh baris demo bermuara pada pemilik berdomain
 * `@demo.aygkos.test` dan dibersihkan lebih dulu.
 */
class DemoDataSeeder extends Seeder
{
    /** Jumlah kost klaster Satu University; juga jumlah kost Bandung pertama. */
    private const CLUSTER_SIZE = 11;

    /** Jumlah baris per perintah insert. */
    private const CHUNK = 500;

    /**
     * Id akun Pemilik Kost demo, berurutan sesuai indeks kost.
     *
     * @var list<string>
     */
    private array $ownerIds = [];

    /**
     * Id kost demo, berurutan sesuai indeks penetapan kota.
     *
     * @var list<string>
     */
    private array $kostIds = [];

    /**
     * Id tipe kamar demo, dikelompokkan per indeks kost.
     *
     * @var array<int, list<string>>
     */
    private array $roomTypeIds = [];

    /** Id Admin demo yang mencatat peninjauan. */
    private string $reviewerId = '';

    public function run(): void
    {
        $this->assertMasterData();
        $this->purge();
        $this->copyAssets();

        DB::transaction(function (): void {
            $this->seedUsers();
            $this->seedKosts();
            $this->seedRoomTypes();
            $this->seedPhotos();
            $this->seedDocuments();
            $this->seedKostPivots();
            $this->seedRoomTypePivots();
        });

        $this->command?->info(sprintf(
            'Data demo siap: %d pemilik, %d kost, %d tipe kamar.',
            count($this->ownerIds),
            count($this->kostIds),
            array_sum(array_map('count', $this->roomTypeIds)),
        ));
    }

    /**
     * Pastikan data master yang menjadi acuan sudah ada.
     */
    private function assertMasterData(): void
    {
        foreach (['roles', 'facilities', 'rules', 'specifications'] as $table) {
            if (! DB::table($table)->exists()) {
                throw new RuntimeException(
                    "Tabel {$table} kosong. Jalankan \"php artisan db:seed\" lebih dulu."
                );
            }
        }
    }

    /**
     * Hapus seluruh data demo dari pemanggilan sebelumnya.
     */
    private function purge(): void
    {
        $ownerIds = DB::table('users')
            ->where('email', 'like', '%'.KostTemplate::EMAIL_DOMAIN)
            ->pluck('id')
            ->all();

        if ($ownerIds === []) {
            return;
        }

        // Kost demo dihapus permanen supaya baris terhapus lunak tidak
        // menyisakan bentrok unique (kost_id, name) pada pemanggilan berikutnya.
        Kost::withTrashed()->whereIn('owner_id', $ownerIds)->forceDelete();

        DB::table('users')->whereIn('id', $ownerIds)->delete();
    }

    /**
     * Salin aset demo ke penyimpanan, sekali per berkas.
     */
    private function copyAssets(): void
    {
        $sourceDirectory = base_path(KostTemplate::ASSET_DIRECTORY);

        foreach (KostTemplate::photoPaths() as $path) {
            $source = $sourceDirectory.'/'.basename($path);

            if (Storage::disk('public')->exists($path)) {
                continue;
            }

            Storage::disk('public')->put($path, $this->readAsset($source));
        }

        $documentPath = KostTemplate::DOCUMENT_PATH;

        if (! Storage::disk('local')->exists($documentPath)) {
            Storage::disk('local')->put(
                $documentPath,
                $this->readAsset($sourceDirectory.'/'.basename($documentPath)),
            );
        }
    }

    private function readAsset(string $path): string
    {
        if (! is_file($path)) {
            throw new RuntimeException("Aset demo tidak ditemukan: {$path}");
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Aset demo tidak terbaca: {$path}");
        }

        return $contents;
    }

    /**
     * Buat 500 akun Pemilik Kost demo dan satu Admin demo sebagai peninjau.
     */
    private function seedUsers(): void
    {
        $ownerRoleId = (string) DB::table('roles')->where('name', 'pemilik_kost')->value('id');
        $adminRoleId = (string) DB::table('roles')->where('name', 'admin')->value('id');

        for ($number = 1; $number <= KostTemplate::OWNERS; $number++) {
            $user = User::factory()->create([
                'role_id' => $ownerRoleId,
                'email' => sprintf('pemilik%03d%s', $number, KostTemplate::EMAIL_DOMAIN),
                'whatsapp_number' => '0812'.str_pad((string) $number, 7, '0', STR_PAD_LEFT),
                'whatsapp_verified_at' => now(),
                'email_verified_at' => now(),
                'is_active' => $number > KostTemplate::INACTIVE_OWNERS,
            ]);

            $this->ownerIds[] = $user->id;
        }

        $this->reviewerId = User::factory()->create([
            'role_id' => $adminRoleId,
            'name' => 'Admin Demo',
            'email' => 'admin'.KostTemplate::EMAIL_DOMAIN,
            'email_verified_at' => now(),
            'is_active' => true,
        ])->id;
    }

    /**
     * Tulis 700 kost: 11 klaster Satu University di Bandung, sisanya di
     * jangkar kecamatan tiap kota.
     */
    private function seedKosts(): void
    {
        $statuses = $this->statuses();
        $anchors = CityAnchors::all();
        $cluster = CityAnchors::cluster();
        $prefixes = KostTemplate::namePrefixes();
        $descriptions = KostTemplate::descriptions();
        $reasons = KostTemplate::statusReasons();
        $now = now();
        $rows = [];
        $index = 0;

        foreach (KostTemplate::cityCounts() as $city => $count) {
            $cityAnchors = $anchors[$city];

            for ($local = 0; $local < $count; $local++) {
                if ($city === 'Bandung' && $local < self::CLUSTER_SIZE) {
                    $anchor = $cluster[$local];
                    $latitude = $anchor['lat'];
                    $longitude = $anchor['lon'];
                    $street = $anchor['street'];
                    $district = $anchor['district'];
                } else {
                    $anchor = $cityAnchors[$index % count($cityAnchors)];
                    $offset = $this->offset($index, $anchor['lat']);
                    $latitude = $anchor['lat'] + $offset['lat'];
                    $longitude = $anchor['lon'] + $offset['lon'];
                    $street = $anchor['street'];
                    $district = $anchor['district'];
                }

                $status = $statuses[$index];
                $number = ($index * 7) % 200 + 1;
                $createdAt = $this->moment($now, $index);
                $reviewed = in_array($status, ['disetujui', 'ditolak', 'ditangguhkan'], true);
                $id = (string) Str::uuid7();

                $rows[] = [
                    'id' => $id,
                    'owner_id' => $this->ownerFor($index),
                    'reviewed_by' => $reviewed ? $this->reviewerId : null,
                    'name' => $prefixes[$index % count($prefixes)].' '.$this->shortStreet($street).' '.$number,
                    'address' => sprintf('%s No. %d, %s, %s', $street, $number, $district, $city),
                    'city' => $city,
                    'latitude' => round($latitude, 7),
                    'longitude' => round($longitude, 7),
                    'type' => KostTemplate::KOST_TYPES[$index % count(KostTemplate::KOST_TYPES)],
                    'description' => $descriptions[$index % count($descriptions)],
                    'status' => $status,
                    'status_reason' => $this->statusReason($status, $index, $reasons),
                    'reviewed_at' => $reviewed ? $createdAt->copy()->addDays(2) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                    'deleted_at' => $this->isTrashed($index)
                        ? $createdAt->copy()->addDays(30)
                        : null,
                ];

                $this->kostIds[] = $id;
                $index++;
            }
        }

        $this->insertRows('kosts', $rows);
    }

    /**
     * Distribusi status kost, dengan 11 kost klaster selalu disetujui.
     *
     * @return list<string>
     */
    private function statuses(): array
    {
        $statuses = array_fill(0, KostTemplate::KOSTS, 'disetujui');
        $others = [];

        foreach (KostTemplate::statusCounts() as $status => $count) {
            if ($status === 'disetujui') {
                continue;
            }

            for ($i = 0; $i < $count; $i++) {
                $others[] = $status;
            }
        }

        // Kost terhapus lunak tetap disetujui, jadi tidak ikut dibagi status lain.
        $slots = [];

        for ($index = self::CLUSTER_SIZE; $index < KostTemplate::KOSTS; $index++) {
            if (! $this->isTrashed($index)) {
                $slots[] = $index;
            }
        }

        $total = count($others);
        $available = count($slots);

        foreach ($others as $position => $status) {
            $statuses[$slots[intdiv(($position + 1) * $available, $total + 1)]] = $status;
        }

        /** @var list<string> $statuses */
        return $statuses;
    }

    private function isTrashed(int $index): bool
    {
        return $index >= self::CLUSTER_SIZE
            && $index < self::CLUSTER_SIZE + KostTemplate::TRASHED_KOSTS;
    }

    private function ownerFor(int $index): string
    {
        if ($index < 300) {
            return $this->ownerIds[$index];
        }

        return $this->ownerIds[300 + intdiv($index - 300, 2)];
    }

    /**
     * @param  array<string, list<string>>  $reasons
     */
    private function statusReason(string $status, int $index, array $reasons): ?string
    {
        if (! isset($reasons[$status])) {
            return null;
        }

        $options = $reasons[$status];

        return $options[$index % count($options)];
    }

    private function shortStreet(string $street): string
    {
        return trim((string) preg_replace('/^Jalan\s+/i', '', $street));
    }

    /**
     * Geser 150-350 m dari jangkar, arah ditentukan indeks baris sehingga
     * hasilnya deterministik tanpa memakai rand() global.
     *
     * @return array{lat: float, lon: float}
     */
    private function offset(int $index, float $latitude): array
    {
        $distance = 150 + ($index * 37) % 201;
        $angle = (($index * 137) % 360) * M_PI / 180;

        return [
            'lat' => $distance * cos($angle) / 111320,
            'lon' => $distance * sin($angle) / (111320 * cos(deg2rad($latitude))),
        ];
    }

    private function moment(CarbonImmutable $now, int $index): CarbonImmutable
    {
        return $now->copy()->subDays(120)->addMinutes($index * 7);
    }

    /**
     * Tulis 1500 tipe kamar: 600 kost dua tipe, 100 kost tiga tipe.
     */
    private function seedRoomTypes(): void
    {
        $blueprints = KostTemplate::roomTypeBlueprints();
        $inactive = $this->inactiveRoomTypeSlots();
        $withThree = self::CLUSTER_SIZE + 89;
        $now = now();
        $rows = [];
        $room = 0;

        foreach ($this->kostIds as $kostIndex => $kostId) {
            $this->roomTypeIds[$kostIndex] = [];
            $count = $kostIndex < $withThree ? 3 : 2;

            for ($position = 0; $position < $count; $position++) {
                $blueprint = $blueprints[($kostIndex + $position) % count($blueprints)];
                $totalRooms = $blueprint['rooms'] + $kostIndex % 4;
                $available = ($kostIndex + $position) % ($totalRooms + 1);
                $id = (string) Str::uuid7();

                $rows[] = [
                    'id' => $id,
                    'kost_id' => $kostId,
                    'name' => $blueprint['name'],
                    'price_per_month' => $blueprint['price'] + (($kostIndex * 50000) % 300000),
                    'total_rooms' => $totalRooms,
                    'available_rooms' => $available,
                    'notes' => 'Harga sudah termasuk listrik dan air.',
                    'status' => isset($inactive[$room]) ? 'nonaktif' : 'aktif',
                    'created_at' => $this->moment($now, $kostIndex),
                    'updated_at' => $this->moment($now, $kostIndex),
                    'deleted_at' => null,
                ];

                $this->roomTypeIds[$kostIndex][] = $id;
                $room++;
            }
        }

        $this->insertRows('room_types', $rows);
    }

    /**
     * Posisi baris tipe kamar yang berstatus nonaktif, disebar merata.
     *
     * @return array<int, true>
     */
    private function inactiveRoomTypeSlots(): array
    {
        $slots = [];
        $total = KostTemplate::INACTIVE_ROOM_TYPES;

        for ($i = 0; $i < $total; $i++) {
            $slots[intdiv(($i + 1) * KostTemplate::ROOM_TYPES, $total + 1)] = true;
        }

        return $slots;
    }

    /**
     * Satu foto bangunan utama per kost dan satu foto utama per tipe kamar.
     */
    private function seedPhotos(): void
    {
        $paths = KostTemplate::photoPaths();
        $rows = [];

        foreach ($this->kostIds as $kostIndex => $kostId) {
            $rows[] = [
                'id' => (string) Str::uuid7(),
                'kost_id' => $kostId,
                'room_type_id' => null,
                'category' => 'bangunan',
                'photo_path' => $paths[$kostIndex % count($paths)],
                'sort_order' => 0,
                'is_primary' => true,
            ];

            foreach ($this->roomTypeIds[$kostIndex] as $roomIndex => $roomTypeId) {
                $rows[] = [
                    'id' => (string) Str::uuid7(),
                    'kost_id' => $kostId,
                    'room_type_id' => $roomTypeId,
                    'category' => 'kamar',
                    'photo_path' => $paths[($kostIndex + $roomIndex + 1) % count($paths)],
                    'sort_order' => 0,
                    'is_primary' => true,
                ];
            }
        }

        $this->insertRows('photos', $rows);
    }

    /**
     * Dokumen NIB dan surat pernyataan untuk setiap kost demo.
     */
    private function seedDocuments(): void
    {
        $rows = [];

        foreach ($this->kostIds as $kostId) {
            foreach (['nib', 'surat_pernyataan'] as $type) {
                $rows[] = [
                    'id' => (string) Str::uuid7(),
                    'kost_id' => $kostId,
                    'type' => $type,
                    'file_path' => KostTemplate::DOCUMENT_PATH,
                ];
            }
        }

        $this->insertRows('kost_documents', $rows);
    }

    /**
     * Fasilitas umum dan peraturan kost untuk setiap kost demo.
     */
    private function seedKostPivots(): void
    {
        $facilities = $this->ids('facilities', 'umum');
        $rules = $this->ids('rules', 'kost');
        $facilityRows = [];
        $ruleRows = [];

        foreach ($this->kostIds as $kostIndex => $kostId) {
            $facilityCount = 4 + $kostIndex % 4;

            for ($i = 0; $i < $facilityCount; $i++) {
                $facilityRows[] = [
                    'kost_id' => $kostId,
                    'facility_id' => $facilities[($kostIndex + $i) % count($facilities)],
                ];
            }

            $ruleCount = 2 + $kostIndex % 3;

            for ($i = 0; $i < $ruleCount; $i++) {
                $ruleRows[] = [
                    'kost_id' => $kostId,
                    'rule_id' => $rules[($kostIndex + $i) % count($rules)],
                ];
            }
        }

        $this->insertRows('kost_facilities', $facilityRows);
        $this->insertRows('kost_rules', $ruleRows);
    }

    /**
     * Fasilitas kamar, peraturan kamar, dan spesifikasi setiap tipe kamar.
     */
    private function seedRoomTypePivots(): void
    {
        $facilities = $this->ids('facilities', 'kamar');
        $rules = $this->ids('rules', 'kamar');
        $specifications = $this->specifications();
        $facilityRows = [];
        $ruleRows = [];
        $specificationRows = [];

        foreach ($this->roomTypeIds as $kostIndex => $roomTypeIds) {
            foreach ($roomTypeIds as $position => $roomTypeId) {
                $seed = $kostIndex + $position;

                for ($i = 0; $i < 2 + $seed % 4; $i++) {
                    $facilityRows[] = [
                        'room_type_id' => $roomTypeId,
                        'facility_id' => $facilities[($seed + $i) % count($facilities)],
                    ];
                }

                for ($i = 0; $i < 1 + $seed % count($rules); $i++) {
                    $ruleRows[] = [
                        'room_type_id' => $roomTypeId,
                        'rule_id' => $rules[($seed + $i) % count($rules)],
                    ];
                }

                foreach ($specifications as $specificationIndex => $specification) {
                    if ($specificationIndex > 2 + $seed % 3) {
                        continue;
                    }

                    $specificationRows[] = [
                        'room_type_id' => $roomTypeId,
                        'specification_id' => $specification['id'],
                        'value' => $this->specificationValue(
                            $specification['input_type'],
                            $specification['unit'],
                            $seed,
                        ),
                    ];
                }
            }
        }

        $this->insertRows('room_type_facilities', $facilityRows);
        $this->insertRows('room_type_rules', $ruleRows);
        $this->insertRows('room_type_specifications', $specificationRows);
    }

    private function specificationValue(string $inputType, ?string $unit, int $seed): string
    {
        return match ($inputType) {
            'boolean' => $seed % 2 === 0 ? '1' : '0',
            'number' => match ($unit) {
                'm2' => (string) (9 + $seed % 10),
                'watt' => (string) (450 + 900 * ($seed % 3)),
                default => (string) (1 + $seed % 2),
            },
            default => 'Kasur, lemari pakaian, dan meja belajar',
        };
    }

    /**
     * Id data master menurut nama, disaring per scope bila diberikan.
     *
     * @return list<string>
     */
    private function ids(string $table, ?string $scope = null): array
    {
        $query = DB::table($table)->orderBy('name');

        if ($scope !== null) {
            $query->where('scope', $scope);
        }

        $ids = [];

        foreach ($query->pluck('id') as $id) {
            $ids[] = (string) $id;
        }

        if ($ids === []) {
            throw new RuntimeException("Data master {$table} dengan scope {$scope} tidak ada.");
        }

        return $ids;
    }

    /**
     * @return list<array{id: string, input_type: string, unit: string|null}>
     */
    private function specifications(): array
    {
        $rows = [];

        /** @var object{id: mixed, input_type: mixed, unit: mixed} $specification */
        foreach (DB::table('specifications')->orderBy('name')->get() as $specification) {
            $rows[] = [
                'id' => (string) $specification->id,
                'input_type' => (string) $specification->input_type,
                'unit' => $specification->unit === null ? null : (string) $specification->unit,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function insertRows(string $table, array $rows): void
    {
        try {
            foreach (array_chunk($rows, self::CHUNK) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        } catch (Throwable $exception) {
            throw new RuntimeException("Gagal mengisi tabel {$table}: {$exception->getMessage()}", 0, $exception);
        }
    }
}
