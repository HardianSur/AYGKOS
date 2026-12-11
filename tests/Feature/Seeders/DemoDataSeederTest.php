<?php

use App\Models\Complaint;
use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\DemoData\KostTemplate;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');

    config([
        'demo.seed' => true,
        'demo.password' => 'demo-password-123',
    ]);
});

/**
 * @return array<string, int>
 */
function demoSeederCounts(): array
{
    return [
        'users' => User::query()->count(),
        'roles' => Role::query()->count(),
        'kosts' => Kost::query()->withTrashed()->count(),
        'room_types' => RoomType::query()->withTrashed()->count(),
        'favorites' => Favorite::query()->count(),
        'complaints' => Complaint::query()->count(),
    ];
}

test('the demo seeder fills the planned volumes and stays stable when repeated', function () {
    $this->seed(DemoDataSeeder::class);
    $first = demoSeederCounts();

    $this->seed(DemoDataSeeder::class);
    $second = demoSeederCounts();

    expect($second)->toBe($first)
        ->and($first)->toMatchArray([
            'users' => KostTemplate::SUPER_ADMIN_COUNT
                + KostTemplate::ADMIN_COUNT
                + KostTemplate::CUSTOMER_COUNT
                + KostTemplate::OWNER_COUNT,
            'roles' => 4,
            'kosts' => KostTemplate::KOST_COUNT,
            'room_types' => KostTemplate::ROOM_TYPE_COUNT,
            'favorites' => KostTemplate::FAVORITE_CUSTOMER_COUNT * 7,
            'complaints' => count(Complaint::CATEGORIES) * count(Complaint::STATUSES),
        ]);

    $roleCounts = User::query()
        ->join('roles', 'roles.id', '=', 'users.role_id')
        ->selectRaw('roles.name as name, count(*) as total')
        ->groupBy('roles.name')
        ->pluck('total', 'name')
        ->map(fn ($count): int => (int) $count)
        ->all();

    expect($roleCounts)->toEqual([
        'admin' => KostTemplate::ADMIN_COUNT,
        'customer' => KostTemplate::CUSTOMER_COUNT,
        'pemilik_kost' => KostTemplate::OWNER_COUNT,
        'super_admin' => KostTemplate::SUPER_ADMIN_COUNT,
    ]);
});

test('the demo seeder spreads kost statuses, owners, and reviewers as planned', function () {
    $this->seed(DemoDataSeeder::class);

    $statusCounts = Kost::query()
        ->withTrashed()
        ->selectRaw('status, count(*) as total')
        ->groupBy('status')
        ->pluck('total', 'status')
        ->map(fn ($count): int => (int) $count)
        ->all();

    expect($statusCounts)->toEqual(KostTemplate::statusDistribution())
        ->and(Kost::query()->withTrashed()->whereNotNull('deleted_at')->count())
        ->toBe(KostTemplate::SOFT_DELETED_KOST_COUNT);

    $ownersWithMoreThanOneKost = Kost::query()
        ->withTrashed()
        ->select('owner_id')
        ->groupBy('owner_id')
        ->havingRaw('count(*) > 1')
        ->count();

    expect($ownersWithMoreThanOneKost)->toBe(0)
        ->and(Kost::query()->withTrashed()->whereNotNull('reviewed_by')->distinct()->count('reviewed_by'))
        ->toBeGreaterThan(1);
});

test('the demo seeder covers every complaint category and status with valid rooms', function () {
    $this->seed(DemoDataSeeder::class);

    $pairs = Complaint::query()
        ->get(['category', 'status'])
        ->map(fn (Complaint $complaint): string => $complaint->category.'|'.$complaint->status)
        ->unique();

    expect($pairs)->toHaveCount(count(Complaint::CATEGORIES) * count(Complaint::STATUSES));

    $withRoom = Complaint::query()->whereNotNull('room_type_id')->get();

    expect($withRoom)->not->toBeEmpty()
        ->and(Complaint::query()->whereNull('room_type_id')->count())->toBeGreaterThan(0);

    foreach ($withRoom as $complaint) {
        expect($complaint->roomType)->not->toBeNull()
            ->and($complaint->roomType->kost_id)->toBe($complaint->kost_id)
            ->and($complaint->roomType->status)->toBe('aktif');
    }
});

test('demo rows live in three consecutive months ending this month', function () {
    $this->seed(DemoDataSeeder::class);

    $expected = collect([0, 1, 2])
        ->map(fn (int $offset): string => now()->startOfMonth()->subMonths(2 - $offset)->format('Y-m'))
        ->all();

    foreach ([Kost::class, RoomType::class, Complaint::class] as $model) {
        /** @var list<string> $months */
        $months = $model::query()
            ->pluck('created_at')
            ->map(fn ($date): string => Carbon::parse((string) $date)->format('Y-m'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        expect($months)->toBe($expected);
    }

    expect(Kost::query()->withTrashed()->whereColumn('reviewed_at', '<', 'created_at')->count())
        ->toBe(0)
        ->and(Complaint::query()->whereColumn('responded_at', '<', 'created_at')->count())
        ->toBe(0);
});

test('the demo seeder covers every favorite availability condition', function () {
    $this->seed(DemoDataSeeder::class);

    $customerIds = User::query()
        ->whereHas('role', fn ($query) => $query->where('name', 'customer'))
        ->orderBy('email')
        ->limit(KostTemplate::FAVORITE_CUSTOMER_COUNT)
        ->pluck('id');

    $favorites = Favorite::query()
        ->whereIn('user_id', $customerIds)
        ->with([
            'roomType' => fn ($query) => $query->withTrashed(),
            'roomType.kost' => fn ($query) => $query->withTrashed(),
            'roomType.kost.owner',
        ])
        ->get();

    foreach ($customerIds as $customerId) {
        $rows = $favorites->where('user_id', $customerId);

        expect($rows)->toHaveCount(7)
            ->and($rows->filter(fn (Favorite $favorite): bool => $favorite->availabilityStatus() === 'tersedia'))->toHaveCount(1)
            ->and($rows->filter(fn (Favorite $favorite): bool => $favorite->availabilityStatus() === 'penuh'))->toHaveCount(1)
            ->and($rows->filter(fn (Favorite $favorite): bool => $favorite->availabilityStatus() === 'tidak_tersedia'))->toHaveCount(5)
            ->and($rows->filter(fn (Favorite $favorite): bool => $favorite->roomType?->kost?->owner?->whatsapp_number === null))->toHaveCount(1);
    }
});

test('demo accounts can log in with the configured password', function () {
    $this->seed(DemoDataSeeder::class);

    foreach ([
        'superadmin'.DemoDataSeeder::DEMO_EMAIL_DOMAIN,
        'admin01'.DemoDataSeeder::DEMO_EMAIL_DOMAIN,
        'customer0001'.DemoDataSeeder::DEMO_EMAIL_DOMAIN,
        'pemilik001'.DemoDataSeeder::DEMO_EMAIL_DOMAIN,
    ] as $email) {
        $this->post(route('login'), [
            'email' => $email,
            'password' => 'demo-password-123',
        ])->assertRedirect();

        $this->assertAuthenticated();

        $this->post(route('logout'));
        $this->assertGuest();
    }
});

test('an inactive demo account is rejected at login', function () {
    $this->seed(DemoDataSeeder::class);

    $this->post(route('login'), [
        'email' => 'customer1000'.DemoDataSeeder::DEMO_EMAIL_DOMAIN,
        'password' => 'demo-password-123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('the demo seeder refuses to run without explicit opt-in', function () {
    config(['demo.seed' => false]);

    expect(fn () => (new DemoDataSeeder)->run())
        ->toThrow(RuntimeException::class, 'DEMO_SEED=true');
});

test('the demo seeder refuses to run in production', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    expect(fn () => (new DemoDataSeeder)->run())
        ->toThrow(RuntimeException::class, 'lingkungan produksi');
});

test('the demo seeder refuses a database that already has a non-demo admin', function () {
    $adminRole = Role::firstOrCreate(['name' => 'admin']);

    User::factory()->create([
        'email' => 'admin@example.com',
        'role_id' => $adminRole->id,
    ]);

    expect(fn () => (new DemoDataSeeder)->run())
        ->toThrow(RuntimeException::class, 'Admin atau Super Admin non-demo');
});

test('the demo seeder requires a demo password of at least 12 characters', function () {
    config(['demo.password' => 'pendek']);

    expect(fn () => (new DemoDataSeeder)->run())
        ->toThrow(RuntimeException::class, 'DEMO_SEED_PASSWORD');
});
