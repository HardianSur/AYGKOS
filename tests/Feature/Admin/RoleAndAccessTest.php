<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 */
function roleTestUser(string $role, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $role)->value('id'),
    ], $attributes));
}

test('the role seeder creates exactly four roles and is safe to repeat', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RoleSeeder::class);

    expect(Role::count())->toBe(4)
        ->and(Role::orderBy('name')->pluck('name')->all())
        ->toBe(['admin', 'customer', 'pemilik_kost', 'super_admin']);
});

test('isAdmin covers admin and super admin while isSuperAdmin is narrower', function (string $role, bool $isAdmin, bool $isSuperAdmin) {
    $user = roleTestUser($role);

    expect($user->isAdmin())->toBe($isAdmin)
        ->and($user->isSuperAdmin())->toBe($isSuperAdmin);
})->with([
    ['customer', false, false],
    ['pemilik_kost', false, false],
    ['admin', true, false],
    ['super_admin', true, true],
]);

test('an account without a role is neither admin nor super admin', function () {
    $user = User::factory()->create();
    $user->setRelation('role', null);

    expect($user->isAdmin())->toBeFalse()
        ->and($user->isSuperAdmin())->toBeFalse();
});

test('a super admin opens the admin dashboard and the dashboard redirects there', function () {
    $superAdmin = roleTestUser('super_admin');

    $this->actingAs($superAdmin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('dashboard'));

    $this->actingAs($superAdmin)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});

test('a super admin can open every admin page', function (string $routeName) {
    $superAdmin = roleTestUser('super_admin');

    $this->actingAs($superAdmin)
        ->get(route($routeName))
        ->assertOk();
})->with([
    'admin.dashboard',
    'admin.kosts.index',
    'admin.facilities.index',
    'admin.rules.index',
    'admin.users.index',
]);

test('the admin policy still admits a regular admin', function () {
    $admin = roleTestUser('admin');

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk();
});
