<?php

use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 */
function dashboardUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

function verifiedOwner(): User
{
    return dashboardUser('pemilik_kost', [
        'whatsapp_number' => '628123456789',
        'whatsapp_verified_at' => now(),
    ]);
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('customers are redirected to the landing page', function () {
    $user = dashboardUser('customer');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('home'));
});

test('kost owners are redirected to the owner dashboard', function () {
    $user = verifiedOwner();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('owner.dashboard'));
});

test('admins are redirected to the admin dashboard', function () {
    $user = dashboardUser('admin');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});

test('kost owners can open the owner dashboard', function () {
    $user = verifiedOwner();

    $this->actingAs($user)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('owner/dashboard'));
});

test('customers and admins cannot open the owner dashboard', function () {
    $customer = dashboardUser('customer');
    $admin = dashboardUser('admin');

    $this->actingAs($customer)
        ->get(route('owner.dashboard'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('owner.dashboard'))
        ->assertForbidden();
});

test('admins can open the admin dashboard', function () {
    $user = dashboardUser('admin');

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('dashboard'));
});

test('kost owners and customers cannot open the admin dashboard', function () {
    $owner = verifiedOwner();
    $customer = dashboardUser('customer');

    $this->actingAs($owner)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($customer)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});
