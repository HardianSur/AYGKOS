<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function customerProfileUser(string $role = 'customer'): User
{
    return User::factory()->create([
        'role_id' => Role::where('name', $role)->value('id'),
        ...($role === 'pemilik_kost'
            ? [
                'whatsapp_number' => '628123450000',
                'whatsapp_verified_at' => now(),
            ]
            : []),
    ]);
}

test('customer profile page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('customer.profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/profile')
            ->where('mustVerifyEmail', true)
            ->where('status', null)
            ->has('passwordRules'),
        );
});

test('customer can update name email and avatar', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('customer.profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'avatar' => UploadedFile::fake()->image('foto.jpg', 800, 600),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('customer.profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and($user->email)->toBe('baru@example.com')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->avatar_path)->not->toBeNull();

    Storage::disk('public')->assertExists((string) $user->avatar_path);
});

test('customer password changes with the correct current password', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->put(route('customer.profile.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('customer.profile.edit'));

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('customer password is rejected when the current password is wrong', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from(route('customer.profile.edit'))
        ->put(route('customer.profile.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('customer.profile.edit'));

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('customer password is rejected when the confirmation does not match', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from(route('customer.profile.edit'))
        ->put(route('customer.profile.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'other-password',
        ])
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('customer.profile.edit'));

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('deleting the account is rejected with the wrong password', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from(route('customer.profile.edit'))
        ->delete(route('customer.profile.destroy'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('customer.profile.edit'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull();
});

test('deleting the account ends the session', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->delete(route('customer.profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('guests are redirected to login from the customer profile page', function () {
    $this->get(route('customer.profile.edit'))
        ->assertRedirect(route('login'));
});

test('unverified customers can open the profile page to correct their email', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('customer.profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/profile')
            ->where('mustVerifyEmail', true)
            ->where('status', null)
            ->has('passwordRules'),
        );
});

test('unverified customers can correct their email from the profile page', function () {
    $user = User::factory()->unverified()->create(['email' => 'salah@example.com']);

    $this
        ->actingAs($user)
        ->patch(route('customer.profile.update'), [
            'name' => $user->name,
            'email' => 'benar@example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('customer.profile.edit'));

    $user->refresh();

    expect($user->email)->toBe('benar@example.com')
        ->and($user->email_verified_at)->toBeNull();
});

test('unverified customers cannot change their password or delete their account', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->put(route('customer.profile.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->delete(route('customer.profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('verification.notice'));

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
    expect($user->fresh())->not->toBeNull();
});

test('owners and admins are forbidden from the customer profile page', function (string $role) {
    $user = customerProfileUser($role);

    $this->actingAs($user)
        ->get(route('customer.profile.edit'))
        ->assertForbidden();
})->with(['pemilik_kost', 'admin']);

test('customers are redirected from the settings pages', function (string $routeName) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertRedirect(route('customer.profile.edit'));
})->with(['profile.edit', 'security.edit', 'appearance.edit']);

test('a customer whatsapp number is stored normalized', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('customer.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'whatsapp_number' => '081234567890',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('customer.profile.edit'));

    $user->refresh();

    expect($user->whatsapp_number)->toBe('6281234567890')
        ->and($user->whatsapp_verified_at)->toBeNull();
});

test('a customer whatsapp number can be cleared', function () {
    $user = User::factory()->create(['whatsapp_number' => '6281234567890']);

    $this
        ->actingAs($user)
        ->patch(route('customer.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'whatsapp_number' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->whatsapp_number)->toBeNull();
});

test('a customer whatsapp number with an invalid format is rejected', function () {
    $user = User::factory()->create(['whatsapp_number' => '6281234567890']);

    $this
        ->actingAs($user)
        ->from(route('customer.profile.edit'))
        ->patch(route('customer.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'whatsapp_number' => '12345',
        ])
        ->assertSessionHasErrors('whatsapp_number')
        ->assertRedirect(route('customer.profile.edit'));

    expect($user->refresh()->whatsapp_number)->toBe('6281234567890');
});

test('a customer whatsapp number owned by another account is rejected', function () {
    User::factory()->create(['whatsapp_number' => '6281234567890']);

    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from(route('customer.profile.edit'))
        ->patch(route('customer.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'whatsapp_number' => '6281234567890',
        ])
        ->assertSessionHasErrors('whatsapp_number')
        ->assertRedirect(route('customer.profile.edit'));

    expect($user->refresh()->whatsapp_number)->toBeNull();
});
