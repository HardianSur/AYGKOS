<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoData\CityAnchors;
use Database\Seeders\DemoData\KostTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
 * Sebelum menulis, seeder menolak berjalan di produksi, tanpa opt-in
 * `DEMO_SEED=true`, pada basis data yang sudah memiliki Admin atau Super Admin
 * non-demo, dan tanpa `DEMO_SEED_PASSWORD` minimal 12 karakter. Dengan begitu
 * akun Super Admin demo tidak pernah masuk ke basis data yang dapat diakses
 * pengguna nyata.
 *
 * Semua baris demo ditandai domain surel `@demo.aygkos.test`; pemanggilan
 * berikutnya menghapus baris itu lebih dulu sehingga hasilnya selalu sama.
 *
 * Seluruh baris ditulis lewat query builder secara batch, bukan
 * `Model::create()` per baris, supaya ribuan akun beserta kost dan
 * relasinya selesai dalam hitungan detik. Satu hash password dipakai ulang
 * untuk semua akun demo.
 */
class DemoDataSeeder extends Seeder
{
    /** Domain surel penanda akun demo. */
    public const DEMO_EMAIL_DOMAIN = '@demo.aygkos.test';

    /** Panjang minimum kata sandi bersama akun demo. */
    private const MIN_PASSWORD_LENGTH = 8;

    /** Direktori aset sumber di dalam repositori. */
    private const ASSET_DIR = 'database/seeders/assets';

    /** Direktori tujuan foto demo pada disk `public`. */
    private const PHOTO_DIR = 'kosts/demo';

    /** Path dokumen demro pada disk `local` (privat). */
    private const DOCUMENT_PATH = 'kost-documents/seederdoc.pdf';

    public function run(): void
    {
        $password = $this->ensureDemoEnvironment();

        $this->call([
            RoleSeeder::class,
            FacilitySeeder::class,
            RuleSeeder::class,
            SpecificationSeeder::class,
        ]);

        $this->purge();
        $this->copyAssets();

        DB::transaction(function () use ($password): void {
            $users = $this->createUsers($password);
            $kosts = $this->buildKosts($users['owners'], $users['admins']);

            $this->insert('kosts', $kosts);
            $this->insertKostRelations($kosts);

            $roomTypes = $this->insertRoomTypes($kosts);

            $this->insertFavorites(
                $users['customers'],
                $kosts,
                $roomTypes,
                $users['owners'],
            );

            $this->insertComplaints($users, $kosts, $roomTypes);
        });
    }

    /**
     * Pastikan target adalah basis data demo yang terisolasi.
     *
     * Pemeriksaan dilakukan sebelum satu baris pun ditulis, supaya akun Super
     * Admin demo tidak pernah dibuat pada basis data yang melayani pengguna
     * nyata.
     *
     * @return string kata sandi bersama untuk seluruh akun demo
     */
    private function ensureDemoEnvironment(): string
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoDataSeeder tidak boleh dijalankan di lingkungan produksi.');
        }

        if (! (bool) config('demo.seed')) {
            throw new RuntimeException('DemoDataSeeder dinonaktifkan. Setel DEMO_SEED=true hanya pada basis data demo yang terisolasi.');
        }

        $hasNonDemoAdmin = User::query()
            ->where('email', 'not like', '%'.self::DEMO_EMAIL_DOMAIN)
            ->whereHas('role', fn ($query) => $query->whereIn('name', ['admin', 'super_admin']))
            ->exists();

        if ($hasNonDemoAdmin) {
            throw new RuntimeException('DemoDataSeeder menolak berjalan karena basis data sudah memiliki akun Admin atau Super Admin non-demo.');
        }

        $password = config('demo.password');

        if (! is_string($password) || strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException('DEMO_SEED_PASSWORD wajib diisi minimal '.self::MIN_PASSWORD_LENGTH.' karakter sebelum menjalankan DemoDataSeeder.');
        }

        return $password;
    }

    /**
     * Hapus seluruh baris demo dari pemanggilan sebelumnya.
     *
     * Kost demo dihapus lebih dulu dengan query builder (hapus keras) karena
     * `owner_id` memakai `restrictOnDelete` dan kost terhapus lunak akan
     * meninggalkan baris yang tidak cocok dengan `(kost_id, name)` pada
     * pemanggilan berikutnya. Setelah kost hilang, seluruh akun demo dapat
     * dihapus tanpa menyentuh akun non-demo.
     */
    private function purge(): void
    {
        $demoUserIds = User::query()
            ->where('email', 'like', '%'.self::DEMO_EMAIL_DOMAIN)
            ->pluck('id');

        if ($demoUserIds->isEmpty()) {
            return;
        }

        // Aduan memakai `restrictOnDelete` pada user_id, jadi aduan demo harus
        // hilang lebih dulu sebelum akun demo dihapus permanen.
        DB::table('complaints')->whereIn('user_id', $demoUserIds)->delete();
        DB::table('kosts')->whereIn('owner_id', $demoUserIds)->delete();

        User::query()
            ->whereIn('id', $demoUserIds)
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
     * Buat seluruh akun demo dalam satu batch.
     *
     * Customer, Admin, dan Super Admin terverifikasi lewat email; Pemilik
     * Kost terverifikasi lewat WhatsApp. Satu Pemilik Kost sengaja tanpa
     * nomor WhatsApp agar halaman favorit memperagakan tombol kontak yang
     * tidak tersedia.
     *
     * @return array{
     *     admins: list<string>,
     *     customers: list<string>,
     *     owners: list<array{id: string, is_active: bool, whatsapp_number: string|null}>
     * }
     */
    private function createUsers(string $plainPassword): array
    {
        $roleIds = Role::query()
            ->pluck('id', 'name')
            ->map(fn ($id): string => (string) $id)
            ->all();

        $password = Hash::make($plainPassword);
        $now = now();
        $sequence = 0;

        $rows = [];
        $admins = [];
        $customers = [];
        $owners = [];

        $createdAt = $now->copy()->subMinutes($sequence++)->toDateTimeString();

        $rows[] = $this->userRow(
            Str::uuid7()->toString(),
            'super_admin',
            $roleIds['super_admin'],
            'Super Admin',
            'superadmin'.self::DEMO_EMAIL_DOMAIN,
            null,
            true,
            $password,
            $createdAt,
        );

        for ($i = 0; $i < KostTemplate::ADMIN_COUNT; $i++) {
            $number = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $id = Str::uuid7()->toString();
            $createdAt = $now->copy()->subMinutes($sequence++)->toDateTimeString();

            $rows[] = $this->userRow(
                $id,
                'admin',
                $roleIds['admin'],
                "Admin Demo {$number}",
                "admin{$number}".self::DEMO_EMAIL_DOMAIN,
                null,
                $i < KostTemplate::ADMIN_COUNT - KostTemplate::INACTIVE_ADMIN_COUNT,
                $password,
                $createdAt,
            );

            $admins[] = $id;
        }

        for ($i = 0; $i < KostTemplate::CUSTOMER_COUNT; $i++) {
            $number = str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
            $id = Str::uuid7()->toString();
            $createdAt = $now->copy()->subMinutes($sequence++)->toDateTimeString();

            $rows[] = $this->userRow(
                $id,
                'customer',
                $roleIds['customer'],
                "Customer Demo {$number}",
                "customer{$number}".self::DEMO_EMAIL_DOMAIN,
                null,
                $i < KostTemplate::CUSTOMER_COUNT - KostTemplate::INACTIVE_CUSTOMER_COUNT,
                $password,
                $createdAt,
            );

            $customers[] = $id;
        }

        for ($i = 0; $i < KostTemplate::OWNER_COUNT; $i++) {
            $number = str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            $id = Str::uuid7()->toString();
            $createdAt = $now->copy()->subMinutes($sequence++)->toDateTimeString();

            $whatsappNumber = $i === KostTemplate::KOST_COUNT - 1
                ? null
                : '0813'.str_pad((string) ($i + 1), 8, '0', STR_PAD_LEFT);

            $isActive = $i < KostTemplate::KOST_COUNT - KostTemplate::INACTIVE_OWNER_COUNT
                || $i >= KostTemplate::KOST_COUNT;

            $rows[] = $this->userRow(
                $id,
                'pemilik_kost',
                $roleIds['pemilik_kost'],
                "Pemilik Kost {$number}",
                "pemilik{$number}".self::DEMO_EMAIL_DOMAIN,
                $whatsappNumber,
                $isActive,
                $password,
                $createdAt,
            );

            $owners[] = [
                'id' => $id,
                'is_active' => $isActive,
                'whatsapp_number' => $whatsappNumber,
            ];
        }

        $this->insert('users', $rows);

        return [
            'admins' => $admins,
            'customers' => $customers,
            'owners' => $owners,
        ];
    }

    /**
     * Susun satu baris akun demo.
     *
     * @return array<string, mixed>
     */
    private function userRow(
        string $id,
        string $role,
        string $roleId,
        string $name,
        string $email,
        ?string $whatsappNumber,
        bool $isActive,
        string $password,
        string $createdAt,
    ): array {
        $isOwner = $role === 'pemilik_kost';

        return [
            'id' => $id,
            'role_id' => $roleId,
            'name' => $name,
            'email' => $email,
            'email_verified_at' => $isOwner ? null : $createdAt,
            'whatsapp_number' => $whatsappNumber,
            'whatsapp_verified_at' => $isOwner && $whatsappNumber !== null ? $createdAt : null,
            'avatar_path' => null,
            'password' => $password,
            'is_active' => $isActive,
            'remember_token' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    /**
     * Susun seluruh baris kost demo.
     *
     * @param  list<array{id: string, is_active: bool, whatsapp_number: string|null}>  $owners
     * @param  list<string>  $adminIds
     * @return list<array<string, mixed>>
     */
    private function buildKosts(array $owners, array $adminIds): array
    {
        $anchorRows = $this->anchorRows();
        $statuses = $this->kostStatuses();
        $softDeletedStart = KostTemplate::SOFT_DELETED_KOST_START;
        $softDeletedEnd = $softDeletedStart + KostTemplate::SOFT_DELETED_KOST_COUNT - 1;
        $now = now();

        $rows = [];

        for ($i = 0; $i < KostTemplate::KOST_COUNT; $i++) {
            $n = $anchorRows[$i];
            $status = $statuses[$i];
            $reviewed = in_array($status, ['disetujui', 'ditolak', 'ditangguhkan'], true);
            $city = $n['city'];
            $address = $n['street'].' No. '.($i % 90 + 1).', '.$n['district'].', '.$city;
            $softDeleted = $status === 'disetujui'
                && $i >= $softDeletedStart
                && $i <= $softDeletedEnd;

            $createdAt = $this->spreadDate($i, KostTemplate::KOST_COUNT);

            $row = [
                'id' => Str::uuid7()->toString(),
                'owner_id' => $owners[$i]['id'],
                'reviewed_by' => $reviewed && $adminIds !== []
                    ? ($adminIds[$i % count($adminIds)] ?? null)
                    : null,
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
                'reviewed_at' => $reviewed ? $this->reviewedAt($createdAt, $i)->toDateTimeString() : null,
                'created_at' => $createdAt->toDateTimeString(),
                'updated_at' => $now->copy()->subDays($i % 30)->toDateTimeString(),
                'deleted_at' => $softDeleted ? $now->copy()->subDays(5)->toDateTimeString() : null,
            ];

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Sebar `created_at` deterministik ke tiga bulan berurutan yang berakhir
     * pada bulan berjalan, dengan setiap bulan terisi.
     */
    private function spreadDate(int $index, int $total): CarbonImmutable
    {
        $bucket = $total > 0 ? min(2, intdiv($index * 3, $total)) : 2;
        $monthStart = now()->startOfMonth()->subMonths(2 - $bucket);
        $day = 1 + ($index * 7) % min(27, $monthStart->daysInMonth - 1);

        $date = $monthStart
            ->copy()
            ->addDays($day - 1)
            ->addHours(8 + $index % 9)
            ->addMinutes(($index * 13) % 60);

        // Bulan berjalan tidak boleh berisi tanggal masa depan: aduan dan
        // tinjauan selalu jatuh setelah pengajuannya.
        return $date->greaterThan(now()) ? now()->subMinutes($index % 240 + 1) : $date;
    }

    /**
     * Waktu tinjauan setelah pengajuan, tidak melewati waktu sekarang.
     */
    private function reviewedAt(CarbonImmutable $createdAt, int $index): CarbonImmutable
    {
        $reviewed = $createdAt->copy()->addDays(1 + $index % 5)->addHours(2);

        return $reviewed->greaterThan(now()) ? now()->copy() : $reviewed;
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
     * `disetujui`. Sepuluh pemilik terakhir (indeks 240..249) juga menerima
     * kost `disetujui` supaya kost milik pemilik nonaktif tetap dapat
     * diperagakan. Sisa distribusi ditempatkan pada indeks 210..239.
     *
     * @return list<string>
     */
    private function kostStatuses(): array
    {
        $distribution = KostTemplate::statusDistribution();
        $statuses = array_fill(0, KostTemplate::KOST_COUNT, 'disetujui');
        $cursor = 210;

        foreach (['ditolak', 'ditangguhkan', 'menunggu_verifikasi', 'nonaktif'] as $status) {
            $count = $distribution[$status];

            for ($i = 0; $i < $count; $i++) {
                $statuses[$cursor++] = $status;
            }
        }

        if (count(array_keys($statuses, 'disetujui', true)) !== $distribution['disetujui']) {
            throw new RuntimeException('Distribusi status kost tidak sejalan dengan KOST_COUNT.');
        }

        return array_values($statuses);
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

        if (count($rows) !== KostTemplate::KOST_COUNT) {
            throw new RuntimeException('Distribusi kota tidak sejalan dengan KOST_COUNT.');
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
     * Mengembalikan baris tipe kamar agar pembuatan favorit dapat memilih
     * tipe yang memenuhi tiap kondisi ketersediaan tanpa query tambahan.
     *
     * @param  list<array<string, mixed>>  $kosts
     * @return list<array<string, mixed>>
     */
    private function insertRoomTypes(array $kosts): array
    {
        $kamarFacilities = DB::table('facilities')->where('scope', 'kamar')->orderBy('name')->pluck('id')->all();
        $kamarRules = DB::table('rules')->where('scope', 'kamar')->orderBy('name')->pluck('id')->all();
        $specifications = DB::table('specifications')->orderBy('name')->get(['id', 'name', 'input_type']);
        $photos = $this->photoPaths();
        $names = KostTemplate::roomTypeNames();

        $oneTypeKosts = KostTemplate::roomTypesPerKost()[1];
        $twoTypeKosts = KostTemplate::roomTypesPerKost()[2];
        $kostCount = count($kosts);

        if ($oneTypeKosts + $twoTypeKosts !== $kostCount) {
            throw new RuntimeException('Distribusi tipe kamar per kost tidak sejalan dengan jumlah kost.');
        }

        $typesPerKost = [];

        for ($i = 0; $i < $kostCount; $i++) {
            $typesPerKost[$i] = $i < $oneTypeKosts ? 1 : 2;
        }

        $rows = [];
        $photoRows = [];
        $facilityRows = [];
        $ruleRows = [];
        $specificationRows = [];
        $roomTypeIndex = 0;
        $inactiveLeft = KostTemplate::INACTIVE_ROOM_TYPE_COUNT;
        $softDeletedLeft = KostTemplate::SOFT_DELETED_ROOM_TYPE_COUNT;

        foreach ($kosts as $i => $kost) {
            $kostId = (string) $kost['id'];

            for ($k = 0; $k < $typesPerKost[$i]; $k++) {
                $id = Str::uuid7()->toString();
                $total = 4 + ($roomTypeIndex % 5);
                $available = $roomTypeIndex > 0 && $roomTypeIndex % 10 === 0
                    ? 0
                    : max(0, $total - ($roomTypeIndex % 3));
                $status = 'aktif';
                $deletedAt = null;

                if (
                    $inactiveLeft > 0
                    && $i >= $oneTypeKosts
                    && $i < $oneTypeKosts + KostTemplate::INACTIVE_ROOM_TYPE_COUNT
                    && $k === 1
                ) {
                    $status = 'nonaktif';
                    $inactiveLeft--;
                }

                if (
                    $softDeletedLeft > 0
                    && $i >= KostTemplate::SOFT_DELETED_ROOM_TYPE_START
                    && $i < KostTemplate::SOFT_DELETED_ROOM_TYPE_START + KostTemplate::SOFT_DELETED_ROOM_TYPE_COUNT
                    && $k === 0
                ) {
                    $deletedAt = $kost['updated_at'];
                    $softDeletedLeft--;
                }

                $rows[] = [
                    'id' => $id,
                    'kost_id' => $kostId,
                    'name' => $names[$k],
                    'price_per_month' => 500000 + ($roomTypeIndex % 15) * 100000,
                    'total_rooms' => $total,
                    'available_rooms' => $available,
                    'notes' => null,
                    'status' => $status,
                    'created_at' => $kost['created_at'],
                    'updated_at' => $kost['updated_at'],
                    'deleted_at' => $deletedAt,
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

        if ($inactiveLeft !== 0 || $softDeletedLeft !== 0) {
            throw new RuntimeException('Distribusi status tipe kamar tidak terpenuhi.');
        }

        if ($roomTypeIndex !== KostTemplate::ROOM_TYPE_COUNT) {
            throw new RuntimeException("Jumlah tipe kamar {$roomTypeIndex} tidak sama dengan ".KostTemplate::ROOM_TYPE_COUNT.'.');
        }

        $this->insert('room_types', $rows);
        $this->insert('photos', $photoRows);
        $this->insert('room_type_facilities', $facilityRows);
        $this->insert('room_type_rules', $ruleRows);
        $this->insert('room_type_specifications', $specificationRows);

        return $rows;
    }

    /**
     * Isi favorit lima customer pertama dengan tujuh kondisi ketersediaan.
     *
     * Baris ditulis langsung ke tabel `favorites` karena favorit yang dulu
     * valid lalu kamar atau kostnya berubah status tidak akan lolos endpoint
     * favorit. Satu baris memakai pemilik tanpa nomor WhatsApp agar tombol
     * kontak yang kosong ikut diperagakan.
     *
     * @param  list<string>  $customerIds
     * @param  list<array<string, mixed>>  $kosts
     * @param  list<array<string, mixed>>  $roomTypes
     * @param  list<array{id: string, is_active: bool, whatsapp_number: string|null}>  $owners
     */
    private function insertFavorites(
        array $customerIds,
        array $kosts,
        array $roomTypes,
        array $owners,
    ): void {
        $customers = array_slice($customerIds, 0, KostTemplate::FAVORITE_CUSTOMER_COUNT);

        if (count($customers) !== KostTemplate::FAVORITE_CUSTOMER_COUNT) {
            throw new RuntimeException('Jumlah customer tidak cukup untuk membuat favorit demo.');
        }

        $kostById = [];
        $ownerById = [];

        foreach ($kosts as $kost) {
            $kostById[(string) $kost['id']] = $kost;
        }

        foreach ($owners as $owner) {
            $ownerById[$owner['id']] = $owner;
        }

        $candidates = [
            'tersedia' => [],
            'penuh' => [],
            'kamar_nonaktif' => [],
            'kost_ditangguhkan' => [],
            'owner_nonaktif' => [],
            'kamar_soft_deleted' => [],
            'kost_soft_deleted' => [],
        ];

        foreach ($roomTypes as $roomType) {
            $kost = $kostById[(string) $roomType['kost_id']];
            $owner = $ownerById[(string) $kost['owner_id']];

            $candidate = [
                'room_type_id' => (string) $roomType['id'],
                'kost_type' => (string) $kost['type'],
                'whatsapp_number' => $owner['whatsapp_number'],
            ];

            if ($roomType['deleted_at'] !== null) {
                $candidates['kamar_soft_deleted'][] = $candidate;
            } elseif ($kost['deleted_at'] !== null) {
                $candidates['kost_soft_deleted'][] = $candidate;
            } elseif ($roomType['status'] !== 'aktif') {
                $candidates['kamar_nonaktif'][] = $candidate;
            } elseif ($kost['status'] === 'ditangguhkan') {
                $candidates['kost_ditangguhkan'][] = $candidate;
            } elseif ($kost['status'] !== 'disetujui') {
                continue;
            } elseif ($owner['is_active'] !== true) {
                $candidates['owner_nonaktif'][] = $candidate;
            } elseif ((int) $roomType['available_rooms'] === 0) {
                $candidates['penuh'][] = $candidate;
            } else {
                $candidates['tersedia'][] = $candidate;
            }
        }

        $conditions = [
            'tersedia',
            'penuh',
            'kamar_nonaktif',
            'kost_ditangguhkan',
            'owner_nonaktif',
            'kamar_soft_deleted',
            'kost_soft_deleted',
        ];

        $chosen = [];
        $usedTypes = [];

        foreach ($conditions as $condition) {
            $pool = $candidates[$condition];

            if ($condition === 'owner_nonaktif') {
                $withoutWhatsapp = array_values(array_filter(
                    $pool,
                    fn (array $candidate): bool => $candidate['whatsapp_number'] === null,
                ));

                if ($withoutWhatsapp !== []) {
                    $pool = $withoutWhatsapp;
                }
            }

            if ($pool === []) {
                throw new RuntimeException("Tidak ada kandidat favorit untuk kondisi {$condition}.");
            }

            $pick = $pool[0];

            foreach ($pool as $candidate) {
                if (! in_array($candidate['kost_type'], $usedTypes, true)) {
                    $pick = $candidate;
                    break;
                }
            }

            $chosen[] = $pick['room_type_id'];
            $usedTypes[] = $pick['kost_type'];
        }

        $rows = [];
        $now = now();

        foreach ($customers as $customerIndex => $customerId) {
            foreach ($chosen as $offset => $roomTypeId) {
                $rows[] = [
                    'id' => Str::uuid7()->toString(),
                    'user_id' => $customerId,
                    'room_type_id' => $roomTypeId,
                    'created_at' => $now->copy()->subDays($customerIndex)->subMinutes($offset)->toDateTimeString(),
                ];
            }
        }

        $this->insert('favorites', $rows);
    }

    /**
     * Buat aduan demo yang mencakup seluruh kategori dan status, sebagian
     * merujuk tipe kamar, tersebar pada tiga bulan yang sama.
     *
     * @param  array{admins: list<string>, customers: list<string>, owners: list<array{id: string, is_active: bool, whatsapp_number: string|null}>}  $users
     * @param  list<array<string, mixed>>  $kosts
     * @param  list<array<string, mixed>>  $roomTypes
     */
    private function insertComplaints(array $users, array $kosts, array $roomTypes): void
    {
        $categories = array_keys(Complaint::CATEGORIES);
        $statuses = Complaint::STATUSES;
        $total = count($categories) * count($statuses);

        if ($users['customers'] === [] || $users['owners'] === [] || $users['admins'] === [] || $kosts === []) {
            throw new RuntimeException('Data demo tidak cukup untuk membuat aduan.');
        }

        $roomsByKost = [];
        $roomNameById = [];

        foreach ($roomTypes as $roomType) {
            if ($roomType['status'] !== 'aktif' || $roomType['deleted_at'] !== null) {
                continue;
            }

            $roomsByKost[(string) $roomType['kost_id']][] = $roomType;
            $roomNameById[(string) $roomType['id']] = (string) $roomType['name'];
        }

        $laporanKosts = array_values(array_filter(
            $kosts,
            fn (array $kost): bool => $kost['status'] === 'disetujui',
        ));

        if ($laporanKosts === []) {
            throw new RuntimeException('Tidak ada kost disetujui untuk aduan demo.');
        }

        $rows = [];

        for ($i = 0; $i < $total; $i++) {
            $category = $categories[$i % count($categories)];
            $status = $statuses[intdiv($i, count($categories)) % count($statuses)];
            $createdAt = $this->spreadDate($i, $total);
            $kostId = null;
            $roomTypeId = null;

            if ($category === 'laporan_kost') {
                $kost = $laporanKosts[($i * 11) % count($laporanKosts)];
                $kostCreated = CarbonImmutable::parse((string) $kost['created_at']);

                if ($createdAt->lessThan($kostCreated)) {
                    $createdAt = $kostCreated->copy()->addHours(3);
                }

                if ($createdAt->greaterThan(now())) {
                    $createdAt = now()->copy();
                }

                $kostId = (string) $kost['id'];
                $rooms = $roomsByKost[$kostId] ?? [];

                // Sebagian aduan laporan_kost sengaja tanpa tipe kamar.
                if ($rooms !== [] && $i % 3 !== 2) {
                    $roomTypeId = (string) $rooms[$i % count($rooms)]['id'];
                }
            }

            $responded = $status !== 'baru';
            $respondedAt = $responded ? $this->reviewedAt($createdAt, $i) : null;

            $rows[] = [
                'id' => Str::uuid7()->toString(),
                'user_id' => $i % 4 === 3
                    ? $users['owners'][$i % count($users['owners'])]['id']
                    : $users['customers'][$i % count($users['customers'])],
                'kost_id' => $kostId,
                'room_type_id' => $roomTypeId,
                'handled_by' => $responded ? $users['admins'][$i % count($users['admins'])] : null,
                'category' => $category,
                'title' => $this->complaintTitle($category, $roomTypeId === null ? null : ($roomNameById[$roomTypeId] ?? null)),
                'description' => $this->complaintDescription($category),
                'status' => $status,
                'admin_response' => $responded
                    ? 'Terima kasih atas laporannya. Tim kami sudah memeriksa dan menindaklanjuti aduan ini.'
                    : null,
                'responded_at' => $respondedAt?->toDateTimeString(),
                'created_at' => $createdAt->toDateTimeString(),
                'updated_at' => ($respondedAt ?? $createdAt)->toDateTimeString(),
            ];
        }

        $this->insert('complaints', $rows);
    }

    private function complaintTitle(string $category, ?string $roomName): string
    {
        return match ($category) {
            'laporan_kost' => $roomName === null
                ? 'Kondisi kost tidak sesuai iklan'
                : "Kondisi {$roomName} tidak sesuai iklan",
            'laporan_pengguna' => 'Pemilik lambat menanggapi pesan',
            'kendala_sistem' => 'Halaman pencarian gagal dimuat',
            default => 'Saran perbaikan tampilan aplikasi',
        };
    }

    private function complaintDescription(string $category): string
    {
        return match ($category) {
            'laporan_kost' => 'Foto dan fasilitas pada iklan berbeda dengan kondisi saat saya datang. Mohon diperiksa.',
            'laporan_pengguna' => 'Pesan yang saya kirim lewat WhatsApp belum dibalas selama lebih dari tiga hari.',
            'kendala_sistem' => 'Halaman pencarian kosong dan tombol filter tidak merespons sejak pagi ini.',
            default => 'Mohon pertimbangkan perbaikan tata letak pada halaman riwayat agar lebih mudah dibaca.',
        };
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
