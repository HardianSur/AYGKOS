<?php

use App\Models\Kost;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;

function kostNotificationUser(string $roleName): User
{
    $attributes = $roleName === 'pemilik_kost'
        ? [
            'whatsapp_number' => fake()->unique()->numerify('628##########'),
            'whatsapp_verified_at' => now(),
        ]
        : [];

    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

function kostNotificationKost(User $owner): Kost
{
    return Kost::create([
        'owner_id' => $owner->id,
        'name' => 'Kost Notifikasi',
        'address' => 'Jl. Notifikasi No. 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'campur',
    ]);
}

function kostNotification(User $user, string $referenceId, ?CarbonImmutable $readAt = null): Notification
{
    return Notification::create([
        'user_id' => $user->id,
        'type' => 'pengajuan_kost',
        'message' => 'Kost menunggu verifikasi Admin.',
        'reference_type' => 'kost',
        'reference_id' => $referenceId,
        'read_at' => $readAt,
    ]);
}

test('an admin kost notification opens the existing admin detail', function () {
    $admin = kostNotificationUser('admin');
    $owner = kostNotificationUser('pemilik_kost');
    $kost = kostNotificationKost($owner);
    $notification = kostNotification($admin, $kost->id);

    $this->actingAs($admin)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('admin.kosts.show', $kost));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('an admin kost notification falls back to the admin list when the kost is gone', function () {
    $admin = kostNotificationUser('admin');
    $notification = kostNotification($admin, fake()->uuid());

    $this->actingAs($admin)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('admin.kosts.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('an owner kost notification returns to the owner kost list', function () {
    $owner = kostNotificationUser('pemilik_kost');
    $kost = kostNotificationKost($owner);
    $notification = kostNotification($owner, $kost->id);

    $this->actingAs($owner)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('owner.kosts.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('a previously read kost notification keeps its timestamp and owner destination', function () {
    $owner = kostNotificationUser('pemilik_kost');
    $kost = kostNotificationKost($owner);
    $readAt = now()->subDay()->toImmutable();
    $notification = kostNotification($owner, $kost->id, $readAt);

    $this->actingAs($owner)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('owner.kosts.index'));

    expect($notification->fresh()->read_at->toDateTimeString())
        ->toBe($readAt->toDateTimeString());
});
