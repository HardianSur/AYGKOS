<?php

use App\Models\Kost;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * @param  array<string, mixed>  $attributes
 */
function kostLifecycleUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

function kostLifecycleOwner(array $attributes = []): User
{
    return kostLifecycleUser('pemilik_kost', array_merge([
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

function kostLifecycleKost(User $owner): Kost
{
    return Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Melati No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
    ]);
}

function kostLifecycleAllowed(User $user, Kost $kost, string $ability): bool
{
    return Gate::forUser($user)->allows($ability, $kost);
}

dataset('kost lifecycle abilities', [
    'update' => ['update'],
    'deactivate' => ['deactivate'],
    'activate' => ['activate'],
    'delete' => ['delete'],
    'requestDeletion' => ['requestDeletion'],
    'cancelDeletion' => ['cancelDeletion'],
    'resubmit' => ['resubmit'],
]);

it('allows the verified owner of the kost for every owner lifecycle ability', function (string $ability) {
    $owner = kostLifecycleOwner();
    $kost = kostLifecycleKost($owner);

    if ($ability === 'cancelDeletion') {
        $kost->deletion_requested_at = now();
    }

    if ($ability === 'delete') {
        $kost->status = 'ditolak';
    }

    expect(kostLifecycleAllowed($owner, $kost, $ability))->toBeTrue();
})->with('kost lifecycle abilities');

it('denies an owner of a different kost', function (string $ability) {
    $owner = kostLifecycleOwner();
    $other = kostLifecycleOwner();
    $kost = kostLifecycleKost($owner);

    expect(kostLifecycleAllowed($other, $kost, $ability))->toBeFalse();
})->with('kost lifecycle abilities');

it('denies a customer', function (string $ability) {
    $owner = kostLifecycleOwner();
    $customer = kostLifecycleUser('customer');
    $kost = kostLifecycleKost($owner);

    expect(kostLifecycleAllowed($customer, $kost, $ability))->toBeFalse();
})->with('kost lifecycle abilities');

it('denies an admin on owner lifecycle abilities', function (string $ability) {
    $owner = kostLifecycleOwner();
    $admin = kostLifecycleUser('admin');
    $kost = kostLifecycleKost($owner);

    expect(kostLifecycleAllowed($admin, $kost, $ability))->toBeFalse();
})->with('kost lifecycle abilities');

it('denies an inactive owner', function (string $ability) {
    $owner = kostLifecycleOwner(['is_active' => false]);
    $kost = kostLifecycleKost($owner);

    expect(kostLifecycleAllowed($owner, $kost, $ability))->toBeFalse();
})->with('kost lifecycle abilities');

it('denies an owner who has not verified their identity', function (string $ability) {
    $owner = kostLifecycleOwner(['whatsapp_verified_at' => null]);
    $kost = kostLifecycleKost($owner);

    expect(kostLifecycleAllowed($owner, $kost, $ability))->toBeFalse();
})->with('kost lifecycle abilities');

it('allows only active admins to review deletion requests', function () {
    $admin = kostLifecycleUser('admin');
    $superAdmin = kostLifecycleUser('super_admin');
    $customer = kostLifecycleUser('customer');
    $owner = kostLifecycleOwner();
    $inactiveAdmin = kostLifecycleUser('admin', ['is_active' => false]);

    expect(Gate::forUser($admin)->allows('reviewDeletion', Kost::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('reviewDeletion', Kost::class))->toBeTrue()
        ->and(Gate::forUser($customer)->allows('reviewDeletion', Kost::class))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('reviewDeletion', Kost::class))->toBeFalse()
        ->and(Gate::forUser($inactiveAdmin)->allows('reviewDeletion', Kost::class))->toBeFalse();
});
