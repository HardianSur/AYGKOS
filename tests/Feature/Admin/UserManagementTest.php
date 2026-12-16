<?php

use App\Models\Kost;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 */
function umUser(string $role, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $role)->value('id'),
    ], $attributes));
}

function umOwner(array $attributes = []): User
{
    return umUser('pemilik_kost', array_merge([
        'whatsapp_number' => fake()->unique()->numerify('62812#######'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function umAdminPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Admin Baru',
        'email' => 'admin-baru@example.com',
        'password' => 'password-rahasia',
        'password_confirmation' => 'password-rahasia',
    ], $overrides);
}

test('admin sees the user list with all filters cleared', function () {
    $admin = umUser('admin');
    umUser('customer');
    umOwner();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 3)
            ->where('filters.role', null)
            ->where('filters.status', null)
            ->where('filters.q', null));
});

test('the list filters by role', function () {
    $admin = umUser('admin');
    umUser('customer');
    $owner = umOwner();

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'pemilik_kost']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $owner->id)
            ->where('filters.role', 'pemilik_kost'));
});

test('the list filters by status', function () {
    $admin = umUser('admin');
    umUser('customer');
    $inactive = umUser('customer', ['is_active' => false]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['status' => 'nonaktif']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $inactive->id)
            ->where('filters.status', 'nonaktif'));
});

test('the list searches by name or email', function () {
    $admin = umUser('admin');
    $target = umUser('customer', [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
    ]);
    umUser('customer', [
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['q' => 'Budi']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $target->id));

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['q' => 'siti@example.com']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Siti Aminah'));
});

test('role, status, and search combine', function () {
    $admin = umUser('admin');
    $owner = umOwner(['name' => 'Budi Owner']);
    umUser('customer', ['name' => 'Budi Customer']);

    $this->actingAs($admin)
        ->get(route('admin.users.index', [
            'role' => 'pemilik_kost',
            'status' => 'aktif',
            'q' => 'Budi',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $owner->id));
});

test('the list paginates ten rows and keeps filters on later pages', function () {
    $admin = umUser('admin');
    User::factory()->count(12)->create([
        'role_id' => Role::where('name', 'customer')->value('id'),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'customer']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 10)
            ->where('users.current_page', 1)
            ->where('users.next_page_url', fn ($url) => is_string($url) && str_contains($url, 'role=customer')));

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'customer', 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 2)
            ->where('users.current_page', 2));
});

test('customers and owners cannot open the user list', function (string $role) {
    $user = $role === 'pemilik_kost'
        ? umOwner()
        : umUser('customer');

    $this->actingAs($user)
        ->get(route('admin.users.index'))
        ->assertForbidden();
})->with(['customer', 'pemilik_kost']);

test('a guest is redirected to login', function () {
    $this->get(route('admin.users.index'))
        ->assertRedirect(route('login'));
});

test('an admin toggles a customer off and back on', function () {
    $admin = umUser('admin');
    $customer = umUser('customer');

    $this->actingAs($admin)
        ->put(route('admin.users.status', $customer), ['is_active' => false])
        ->assertRedirect();

    expect($customer->fresh()?->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->put(route('admin.users.status', $customer), ['is_active' => true])
        ->assertRedirect();

    expect($customer->fresh()?->is_active)->toBeTrue();
});

test('an admin toggles a kost owner', function () {
    $admin = umUser('admin');
    $owner = umOwner();

    $this->actingAs($admin)
        ->put(route('admin.users.status', $owner), ['is_active' => false])
        ->assertRedirect();

    expect($owner->fresh()?->is_active)->toBeFalse();
});

test('an admin cannot toggle another admin', function () {
    $admin = umUser('admin');
    $other = umUser('admin');

    $this->actingAs($admin)
        ->put(route('admin.users.status', $other), ['is_active' => false])
        ->assertForbidden();

    expect($other->fresh()?->is_active)->toBeTrue();
});

test('an admin cannot toggle a super admin', function () {
    $admin = umUser('admin');
    $superAdmin = umUser('super_admin');

    $this->actingAs($admin)
        ->put(route('admin.users.status', $superAdmin), ['is_active' => false])
        ->assertForbidden();

    expect($superAdmin->fresh()?->is_active)->toBeTrue();
});

test('a super admin can toggle an admin', function () {
    $superAdmin = umUser('super_admin');
    $admin = umUser('admin');

    $this->actingAs($superAdmin)
        ->put(route('admin.users.status', $admin), ['is_active' => false])
        ->assertRedirect();

    expect($admin->fresh()?->is_active)->toBeFalse();
});

test('a super admin cannot toggle another super admin', function () {
    $superAdmin = umUser('super_admin');
    $other = umUser('super_admin');

    $this->actingAs($superAdmin)
        ->put(route('admin.users.status', $other), ['is_active' => false])
        ->assertForbidden();

    expect($other->fresh()?->is_active)->toBeTrue();
});

test('nobody can toggle their own account', function (string $role) {
    $user = $role === 'super_admin'
        ? umUser('super_admin')
        : umUser('admin');

    $this->actingAs($user)
        ->put(route('admin.users.status', $user), ['is_active' => false])
        ->assertForbidden();

    expect($user->fresh()?->is_active)->toBeTrue();
})->with(['admin', 'super_admin']);

test('the status payload must be a boolean', function () {
    $admin = umUser('admin');
    $customer = umUser('customer');

    $this->actingAs($admin)
        ->put(route('admin.users.status', $customer), [])
        ->assertSessionHasErrors('is_active');

    $this->actingAs($admin)
        ->put(route('admin.users.status', $customer), ['is_active' => 'bukan-boolean'])
        ->assertSessionHasErrors('is_active');

    expect($customer->fresh()?->is_active)->toBeTrue();
});

test('deactivating an owner rejects their next login', function () {
    $admin = umUser('admin');
    $owner = umOwner();

    $this->actingAs($admin)
        ->put(route('admin.users.status', $owner), ['is_active' => false])
        ->assertRedirect();

    $this->post(route('logout'));

    $this->post(route('login'), [
        'email' => $owner->email,
        'password' => 'password',
    ])->assertSessionHasErrors(['email' => trans('auth.inactive')]);

    $this->assertGuest();
});

test('deactivating an owner hides their kost from search', function () {
    $admin = umUser('admin');
    $owner = umOwner();

    $kost = Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost Uji Nonaktif',
        'address' => 'Jl. Uji No. 1',
        'city' => 'Jatinangor',
        'latitude' => -6.9333,
        'longitude' => 107.7667,
        'type' => 'campur',
        'status' => 'disetujui',
    ]);

    $kost->roomTypes()->create([
        'name' => 'Kamar Uji',
        'price_per_month' => 900000,
        'total_rooms' => 2,
        'available_rooms' => 1,
        'status' => 'aktif',
    ]);

    $this->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('kosts.data', 1));

    $this->actingAs($admin)
        ->put(route('admin.users.status', $owner), ['is_active' => false])
        ->assertRedirect();

    $this->get(route('kosts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('kosts.data', 0));
});

test('a super admin creates an admin account that can sign in immediately', function () {
    $superAdmin = umUser('super_admin');

    $this->actingAs($superAdmin)
        ->post(route('admin.users.store'), umAdminPayload())
        ->assertRedirect();

    $newAdmin = User::where('email', 'admin-baru@example.com')->first();

    expect($newAdmin)->not->toBeNull()
        ->and($newAdmin?->role?->name)->toBe('admin')
        ->and($newAdmin?->email_verified_at)->not->toBeNull()
        ->and($newAdmin?->is_active)->toBeTrue();

    $this->post(route('logout'));

    $this->post(route('login'), [
        'email' => 'admin-baru@example.com',
        'password' => 'password-rahasia',
    ])->assertRedirect();

    expect($newAdmin)->not->toBeNull();
    $this->assertAuthenticatedAs($newAdmin);
});

test('only a super admin sees the create admin prop', function (string $role, bool $expected) {
    $user = umUser($role);

    $this->actingAs($user)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('can_create_admin', $expected));
})->with([
    ['super_admin', true],
    ['admin', false],
]);

test('an admin cannot create an admin account', function () {
    $admin = umUser('admin');
    $count = User::count();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), umAdminPayload())
        ->assertForbidden();

    expect(User::count())->toBe($count)
        ->and(User::where('email', 'admin-baru@example.com')->exists())->toBeFalse();
});

test('an inactive super admin cannot create an admin account', function () {
    $superAdmin = umUser('super_admin', ['is_active' => false]);

    $this->actingAs($superAdmin)
        ->post(route('admin.users.store'), umAdminPayload())
        ->assertForbidden();

    expect(User::where('email', 'admin-baru@example.com')->exists())->toBeFalse();
});

test('guests and customers cannot create an admin account', function (string $role) {
    $response = $role === 'guest'
        ? $this->post(route('admin.users.store'), umAdminPayload())
        : $this->actingAs(umUser($role))
            ->post(route('admin.users.store'), umAdminPayload());

    $role === 'guest'
        ? $response->assertRedirect(route('login'))
        : $response->assertForbidden();

    expect(User::where('email', 'admin-baru@example.com')->exists())->toBeFalse();
})->with(['guest', 'customer']);

test('admin creation rejects a duplicate or malformed email', function (string $email) {
    $superAdmin = umUser('super_admin');
    umUser('customer', ['email' => 'admin-baru@example.com']);
    $count = User::count();

    $this->actingAs($superAdmin)
        ->post(route('admin.users.store'), umAdminPayload(['email' => $email]))
        ->assertSessionHasErrors('email');

    expect(User::count())->toBe($count);
})->with(['admin-baru@example.com', 'bukan-email']);

test('admin creation rejects a mismatched or weak password', function (string $password, string $confirmation) {
    $superAdmin = umUser('super_admin');

    $this->actingAs($superAdmin)
        ->post(route('admin.users.store'), umAdminPayload([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ]))
        ->assertSessionHasErrors('password');

    expect(User::where('email', 'admin-baru@example.com')->exists())->toBeFalse();
})->with([
    ['password-rahasia', 'password-berbeda'],
    ['pendek', 'pendek'],
]);

test('a client supplied role never changes the created account role', function () {
    $superAdmin = umUser('super_admin');
    $superAdminRoleId = Role::where('name', 'super_admin')->value('id');

    $this->actingAs($superAdmin)
        ->post(route('admin.users.store'), umAdminPayload([
            'role' => 'super_admin',
            'role_id' => $superAdminRoleId,
        ]))
        ->assertRedirect();

    $newAdmin = User::where('email', 'admin-baru@example.com')->first();

    expect($newAdmin?->role?->name)->toBe('admin');
});
