<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DemoData\CityAnchors;
use Database\Seeders\DemoData\KostTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Mengisi basis data dengan data demo bervolume besar.
 *
 * Seeder ini hanya berjalan bila dipanggil eksplisit:
 *
 *     php artisan db:seed --class=DemoDataSeeder
 *
 * Seeder tidak dirangkai ke `DatabaseSeeder`, jadi `migrate:fresh --seed`,
 * `composer setup`, dan pengujian otomatis tidak ikut menjalankannya.
 * Semua baris demo ditandai domain surel `@demo.aygkos.test`; pemanggilan
 * berikutnya menghapus baris itu lebih dulu sehingga hasilnya selalu sama.
 *
 * Seluruh baris ditulis lewat query builder secara batch, bukan
 * `Model::create()` per baris, supaya 700 kost beserta relasinya selesai
 * dalam hitungan detik.
 */
class DemoDataSeeder extends Seeder
{
    /** Domain surel penanda akun demo. */
    public const DEMO_EMAIL_DOMAIN = '@demo.aygkos.test';

    /** Direktori aset sumber di dalam repositori. */
    private const ASSET_DIR = 'database/seeders/assets';

    /** Direktori tujuan foto demo pada disk `public`. */
    private const PHOTO_DIR = 'kosts/demo';

    /** Path dokumen demo pada disk `local` (privat). */
    private const DOCUMENT_PATH = 'kost-documents/seederdoc.pdf';

    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            FacilitySeeder::class,
            RuleSeeder::class,
            SpecificationSeeder::class,
        ]);

        $this->purge();
        $this->copyAssets();

        DB::transaction(function (): void {
            $adminId = $this->adminId();
            $owners = $this->createOwners();
            $kosts = $this->buildKosts($owners, $adminId);

            $this->insert('kosts', $kosts);
            $this->insertKostRelations($kosts);
            $this->insertRoomTypes($kosts);
        });
    }

    /**
     * Hapus seluruh baris demo dari pemanggilan sebelumnya.
     *
     * Kost demo dihapus lebih dulu dengan `forceDelete()` karena
     * `owner_id` memakai `restrictOnDelete` dan kost terhapus lunak akan
     * meninggalkan baris yang tidak cocok dengan `(kost_id, name)` pada
     * pemanggilan berikutnya. Data non-demo tidak memakai domain demo,
     * jadi tidak pernah ikut terhapus.
     */
    private function purge(): void
    {
        $ownerIds = User::query()
            ->where('email', 'like', '%'.self::DEMO_EMAIL_DOMAIN)
            ->pluck('id');

        if ($ownerIds->isEmpty()) {
            return;
        }

        DB::table('kosts')->whereIn('owner_id', $ownerIds)->delete();

        User::query()
            ->whereIn('id', $ownerIds)
            ->forceDelete();
    }

    /**
     * Salin aset sumber ke penyimpanan, hanya bila belum ada.
     */
    private function copyAssets(): void
    {
        foreach (glob(base_path(self::ASSET_DIR.'/*.webp')) ?: [] as $file) {
            $target = self::PHOTO_DIR.'/'.basename($file);

            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, (string) file_get_contents($file));
            }
        }

        $pdf = base_path(self::ASSET_DIR.'/seederdoc.pdf');

        if (! Storage::disk('local')->exists(self::DOCUMENT_PATH)) {
            Storage::disk('local')->put(self::DOCUMENT_PATH, (string) file_get_contents($pdf));
        }
    }

    /**
     * ID akun Admin peninjau.
     *
     * Memakai Admin hasil `DatabaseSeeder` bila ada; bila tidak, membuat
     * Admin demo yang ikut terhapus pada pemanggilan seeder berikutnya.
     */
    private function adminId(): string
    {
        $adminId = User::query()
            ->whereHas('role', fn ($query) => $query->where('name', 'admin'))
            ->orderBy('created_at')
            ->value('id');

        if (is_string($adminId)) {
            return $adminId;
        }

        $roleId = Role::firstOrCreate(['name' => 'admin'])->id;

        return (string) User::factory()->create([
            'name' => 'Admin Demo',
            'email' => 'admin'.self::DEMO_EMAIL_DOMAIN,
            'role_id' => $roleId,
            'is_active' => true,
        ])->id;
    }

    /**
     * Buat akun Pemilik Kost demo.
     *
     * @return list<string> ID pemilik menurut indeks baris.
     */
    private function createOwners(): array
    {
        $roleId = (string) Role::firstOrCreate(['name' => 'pemilik_kost'])->id;
        $owners = [];

        for ($i = 0; $i < KostTemplate::OWNER_COUNT; $i++) {
            $owner = User::factory()->create([
                'name' => 'Pemilik Kost '.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'email' => 'pemilik'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT).self::DEMO_EMAIL_DOMAIN,
                'role_id' => $roleId,
                'whatsapp_number' => '0813'.str_pad((string) ($i + 1), 8, '0', STR_PAD_LEFT),
                'whatsapp_verified_at' => now(),
                'is_active' => $i < 200 || $i > 207,
            ]);

            $owners[] = (string) $owner->id;
        }

        return $owners;
    }

    /**
     * Susun seluruh baris kost demo.
     *
     * @param  list<string>  $owners
     * @return list<array<string, mixed>>
     */
    private function buildKosts(array $owners, string $adminId): array
    {
        $anchorRows = $this->anchorRows();
        $statuses = $this->kostStatuses();
        $now = now();

        $rows = [];

        for ($i = 0; $i < KostTemplate::KOST_COUNT; $i++) {
            $n = $anchorRows[$i];
            $status = $statuses[$i];
            $reviewed = in_array($status, ['disetujui', 'ditolak', 'ditangguhkan'], true);
            $city = $n['city'];
            $address = $n['street'].' No. '.($i % 90 + 1).', '.$n['district'].', '.$city;

            $row = [
                'id' => Str::uuid7()->toString(),
                'owner_id' => $this->ownerFor($owners, $i),
                'reviewed_by' => $reviewed ? $adminId : null,
                'name' => $this->kostName($i),
                'address' => $address,
                'city' => $city,
                'latitude' => number_format($n['lat'], 7, '.', ''),
                'longitude' => number_format($n['lon'], 7, '.', ''),
                'type' => KostTemplate::kostTypes()[$i % 3],
                'description' => KostTemplate::descriptions()[$i % count(KostTemplate::descriptions())],
                'status' => $status,
                'status_reason' => match ($status) {
                    'ditolak' => 'Dokumen izin usaha tidak terbaca dengan jelas.',
                    'ditangguhkan' => 'Kost ditangguhkan karena laporan pelanggaran aturan.',
                    default => null,
                },
                'reviewed_at' => $reviewed ? $now->copy()->subDays(10 + $i % 60)->toDateTimeString() : null,
                'created_at' => $now->copy()->subDays(120 - ($i % 100))->toDateTimeString(),
                'updated_at' => $now->copy()->subDays($i % 30)->toDateTimeString(),
                'deleted_at' => $status === 'disetujui' && $i >= 615 ? $now->copy()->subDays(5)->toDateTimeString() : null,
            ];

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Pilih pemilik untuk sebuah kost.
     *
     * 300 pemilik pertama memiliki satu kost; 200 pemilik berikutnya
     * memiliki dua kost.
     *
     * @param  list<string>  $owners
     */
    private function ownerFor(array $owners, int $index): string
    {
        if ($index < 300) {
            return $owners[$index];
        }

        return $owners[300 + intdiv($index - 300, 2)];
    }

    /**
     * Susun nama kost yang berbeda per pemilik.
     */
    private function kostName(int $index): string
    {
        $prefixes = KostTemplate::namePrefixes();
        $suffixes = KostTemplate::nameSuffixes();

        return $prefixes[$index % count($prefixes)].' '.$suffixes[intdiv($index, count($prefixes)) % count($suffixes)];
    }

    /**
     * Status tiap kost menurut indeks baris.
     *
     * Sebelas baris pertama adalah klaster Satu University dan selalu
     * `disetujui`; sisanya mengisi sisa distribusi.
     *
     * @return list<string>
     */
    private function kostStatuses(): array
    {
        $statuses = array_fill(0, 11, 'disetujui');

        foreach (KostTemplate::statusDistribution() as $status => $count) {
            if ($status === 'disetujui') {
                $count -= 11;
            }

            $statuses = array_merge($statuses, array_fill(0, $count, $status));
        }

        return $statuses;
    }

    /**
     * Titik koordinat dan alamat tiap kost.
     *
     * Sebelas baris pertama memakai koordinat klaster Satu University;
     * sisanya digeser deterministik dari jangkar kotanya menurut indeks.
     *
     * @return list<array{city: string, lat: float, lon: float, street: string|null, district: string}>
     */
    private function anchorRows(): array
    {
        $rows = [];

        foreach (CityAnchors::cluster() as $point) {
            $rows[] = [
                'city' => 'Bandung',
                'lat' => $point['lat'],
                'lon' => $point['lon'],
                'street' => $point['street'],
                'district' => $point['district'],
            ];
        }

        $cities = [];

        foreach (KostTemplate::cityDistribution() as $city => $count) {
            $cities = array_merge($cities, array_fill(0, $count - ($city === 'Bandung' ? 11 : 0), $city));
        }

        $anchors = CityAnchors::all();

        foreach ($cities as $i => $city) {
            $cityAnchors = $anchors[$city];
            $anchor = $cityAnchors[$i % count($cityAnchors)];
            $distance = 150 + ($i % 5) * 50;
            $angle = deg2rad(($i * 37) % 360);
            $lat = $anchor['lat'] + ($distance * cos($angle)) / 111320;
            $lon = $anchor['lon'] + ($distance * sin($angle)) / (111320 * cos(deg2rad($anchor['lat'])));

            $rows[] = [
                'city' => $city,
                'lat' => round($lat, 7),
                'lon' => round($lon, 7),
                'street' => $anchor['street'],
                'district' => $anchor['district'],
            ];
        }

        return $rows;
    }

    /**
     * Tulis pivot fasilitas, peraturan, foto, dan dokumen kost.
     *
     * @param  list<array<string, mixed>>  $kosts
     */
    private function insertKostRelations(array $kosts): void
    {
        $umum = DB::table('facilities')->where('scope', 'umum')->orderBy('name')->pluck('id')->all();
        $kostRules = DB::table('rules')->where('scope', 'kost')->orderBy('name')->pluck('id')->all();
        $photos = $this->photoPaths();

        $facilityRows = [];
        $ruleRows = [];
        $photoRows = [];
        $documentRows = [];

        foreach ($kosts as $i => $kost) {
            $kostId = (string) $kost['id'];

            $facilityCount = 4 + $i % 4;

            for ($k = 0; $k < $facilityCount && $umum !== []; $k++) {
                $facilityRows[] = [
                    'kost_id' => $kostId,
                    'facility_id' => $umum[($i * 3 + $k) % count($umum)],
                ];
            }

            $ruleCount = min(2 + $i % 3, count($kostRules));

            for ($k = 0; $k < $ruleCount; $k++) {
                $ruleRows[] = [
                    'kost_id' => $kostId,
                    'rule_id' => $kostRules[($i + $k) % count($kostRules)],
                ];
            }

            $photoRows[] = [
                'id' => Str::uuid7()->toString(),
                'kost_id' => $kostId,
                'room_type_id' => null,
                'category' => 'bangunan',
                'photo_path' => $photos[$i % count($photos)],
                'sort_order' => 0,
                'is_primary' => true,
            ];

            foreach (['nib', 'surat_pernyataan'] as $type) {
                $documentRows[] = [
                    'id' => Str::uuid7()->toString(),
                    'kost_id' => $kostId,
                    'type' => $type,
                    'file_path' => self::DOCUMENT_PATH,
                ];
            }
        }

        $this->insert('kost_facilities', $facilityRows);
        $this->insert('kost_rules', $ruleRows);
        $this->insert('photos', $photoRows);
        $this->insert('kost_documents', $documentRows);
    }

    /**
     * Tulis tipe kamar beserta foto dan pivot-nya.
     *
     * @param  list<array<string, mixed>>  $kosts
     */
    private function insertRoomTypes(array $kosts): void
    {
        $kamarFacilities = DB::table('facilities')->where('scope', 'kamar')->orderBy('name')->pluck('id')->all();
        $kamarRules = DB::table('rules')->where('scope', 'kamar')->orderBy('name')->pluck('id')->all();
        $specifications = DB::table('specifications')->orderBy('name')->get(['id', 'name', 'input_type']);
        $photos = $this->photoPaths();
        $names = KostTemplate::roomTypeNames();

        $typesPerKost = [];

        $threeTypeKosts = KostTemplate::roomTypesPerKost()[3];
        $kostCount = count($kosts);

        for ($i = 0; $i < $kostCount; $i++) {
            $typesPerKost[$i] = $i < $threeTypeKosts ? 3 : 2;
        }

        $rows = [];
        $photoRows = [];
        $facilityRows = [];
        $ruleRows = [];
        $specificationRows = [];
        $roomTypeIndex = 0;
        $nonaktifLeft = KostTemplate::INACTIVE_ROOM_TYPE_COUNT;

        foreach ($kosts as $i => $kost) {
            $kostId = (string) $kost['id'];

            for ($k = 0; $k < $typesPerKost[$i]; $k++) {
                $id = Str::uuid7()->toString();
                $total = 4 + ($roomTypeIndex % 5);
                $available = $total - ($roomTypeIndex % 3);
                $status = 'aktif';

                if ($nonaktifLeft > 0 && $roomTypeIndex % 12 === 0) {
                    $status = 'nonaktif';
                    $nonaktifLeft--;
                }

                $rows[] = [
                    'id' => $id,
                    'kost_id' => $kostId,
                    'name' => $names[$k],
                    'price_per_month' => 500000 + ($roomTypeIndex % 15) * 100000,
                    'total_rooms' => $total,
                    'available_rooms' => max(0, $available),
                    'notes' => null,
                    'status' => $status,
                    'created_at' => $kost['created_at'],
                    'updated_at' => $kost['updated_at'],
                    'deleted_at' => null,
                ];

                $photoRows[] = [
                    'id' => Str::uuid7()->toString(),
                    'kost_id' => $kostId,
                    'room_type_id' => $id,
                    'category' => 'kamar',
                    'photo_path' => $photos[$roomTypeIndex % count($photos)],
                    'sort_order' => 0,
                    'is_primary' => true,
                ];

                $facilityCount = min(2 + $roomTypeIndex % 4, count($kamarFacilities));

                for ($f = 0; $f < $facilityCount; $f++) {
                    $facilityRows[] = [
                        'room_type_id' => $id,
                        'facility_id' => $kamarFacilities[($roomTypeIndex + $f) % count($kamarFacilities)],
                    ];
                }

                $ruleCount = min(1 + $roomTypeIndex % 3, count($kamarRules));

                for ($r = 0; $r < $ruleCount; $r++) {
                    $ruleRows[] = [
                        'room_type_id' => $id,
                        'rule_id' => $kamarRules[($roomTypeIndex + $r) % count($kamarRules)],
                    ];
                }

                foreach ($specifications as $specification) {
                    $specificationRows[] = [
                        'room_type_id' => $id,
                        'specification_id' => (string) $specification->id,
                        'value' => $this->specificationValue((string) $specification->input_type, $roomTypeIndex),
                    ];
                }

                $roomTypeIndex++;
            }
        }

        if ($roomTypeIndex !== KostTemplate::ROOM_TYPE_COUNT) {
            throw new RuntimeException("Jumlah tipe kamar {$roomTypeIndex} tidak sama dengan ".KostTemplate::ROOM_TYPE_COUNT.'.');
        }

        $this->insert('room_types', $rows);
        $this->insert('photos', $photoRows);
        $this->insert('room_type_facilities', $facilityRows);
        $this->insert('room_type_rules', $ruleRows);
        $this->insert('room_type_specifications', $specificationRows);
    }

    /**
     * Nilai spesifikasi kamar, selalu berupa string sesuai kolom `value`.
     */
    private function specificationValue(string $inputType, int $index): string
    {
        return match ($inputType) {
            'boolean' => $index % 2 === 0 ? '1' : '0',
            'number' => (string) (4 + $index % 8),
            default => 'Kasur, lemari, meja belajar',
        };
    }

    /**
     * Path foto demo pada disk `public`.
     *
     * @return list<string>
     */
    private function photoPaths(): array
    {
        $paths = [];

        foreach (glob(base_path(self::ASSET_DIR.'/*.webp')) ?: [] as $file) {
            $paths[] = self::PHOTO_DIR.'/'.basename($file);
        }

        sort($paths);

        if ($paths === []) {
            throw new RuntimeException('Aset foto demo tidak ditemukan di '.self::ASSET_DIR.'.');
        }

        return $paths;
    }

    /**
     * Sisipkan baris secara batch.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
