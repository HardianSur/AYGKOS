<?php

use App\Actions\Notification\MarkNotificationRead;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeNotificationUser(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function makeNotificationOwner(array $attributes = []): User
{
    return makeNotificationUser('pemilik_kost', array_merge([
        'whatsapp_number' => fake()->unique()->numerify('628##########'),
        'whatsapp_verified_at' => now(),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function makeNotificationRow(User $user, array $attributes = [], ?DateTimeInterface $createdAt = null): Notification
{
    $notification = Notification::create(array_merge([
        'user_id' => $user->id,
        'type' => 'kost_verification',
        'message' => 'Kost Anda disetujui.',
    ], $attributes));

    if ($createdAt !== null) {
        $notification->forceFill(['created_at' => $createdAt])->save();
        $notification->refresh();
    }

    return $notification;
}

test('the notification page only lists the signed-in user notifications newest first', function () {
    $owner = makeNotificationOwner();
    $other = makeNotificationOwner();

    makeNotificationRow($owner, [
        'message' => 'Tertua',
        'read_at' => now(),
    ], now()->subMinutes(3));
    $unread = makeNotificationRow($owner, ['message' => 'Tengah'], now()->subMinutes(2));
    makeNotificationRow($owner, [
        'message' => 'Terbaru',
        'read_at' => now(),
    ], now()->subMinute());

    makeNotificationRow($other, ['message' => 'Milik orang lain']);

    $this->actingAs($owner)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('notifications.data', 3)
            ->where('notifications.data.0.message', 'Terbaru')
            ->where('notifications.data.1.message', 'Tengah')
            ->where('notifications.data.2.message', 'Tertua')
            ->where('notifications.data.1.id', $unread->id)
            ->where('notifications.data.1.read_at', null)
            ->where('unread_count', 1)
        );
});

test('the notification page paginates ten rows per page', function () {
    $owner = makeNotificationOwner();

    for ($index = 0; $index < 11; $index++) {
        makeNotificationRow($owner, [
            'message' => "Notifikasi {$index}",
        ], now()->subMinutes(11 - $index));
    }

    $this->actingAs($owner)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notifications.data', 10)
            ->where('notifications.total', 11)
            ->where('notifications.current_page', 1)
            ->where('notifications.last_page', 2)
        );

    $this->actingAs($owner)
        ->get(route('notifications.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notifications.data', 1)
            ->where('notifications.current_page', 2)
        );
});

test('the notification page renders an empty state without notifications', function () {
    $owner = makeNotificationOwner();

    $this->actingAs($owner)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('notifications.data', 0)
            ->where('unread_count', 0)
        );
});

test('guests are redirected away from the notification page', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
});

test('guests cannot post to notification routes', function () {
    $this->post(route('notifications.read'), [
        'notification' => Str::uuid()->toString(),
    ])->assertRedirect(route('login'));

    $this->post(route('notifications.readAll'))->assertRedirect(route('login'));
});

test('the mark read action fills read_at once and rejects another user row', function () {
    $owner = makeNotificationOwner();
    $other = makeNotificationOwner();

    $notification = makeNotificationRow($owner);
    $readAt = now()->subDay();
    $alreadyRead = makeNotificationRow($owner, ['read_at' => $readAt]);
    $original = $alreadyRead->fresh()?->read_at?->toIso8601String();
    $foreign = makeNotificationRow($other);

    $action = app(MarkNotificationRead::class);

    expect($action->handle($owner, $notification->id)->read_at)->not->toBeNull()
        ->and($action->handle($owner, $alreadyRead->id)->fresh()?->read_at?->toIso8601String())->toBe($original);

    expect(fn () => $action->handle($owner, $foreign->id))
        ->toThrow(ModelNotFoundException::class);

    expect($foreign->fresh()?->read_at)->toBeNull();
});

test('opening a notification marks it as read', function () {
    $owner = makeNotificationOwner();
    $notification = makeNotificationRow($owner);

    expect($notification->read_at)->toBeNull();

    $this->actingAs($owner)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()?->read_at)->not->toBeNull();
});

test('a notification owned by another user is not marked as read', function () {
    $owner = makeNotificationOwner();
    $other = makeNotificationOwner();
    $notification = makeNotificationRow($other);

    $this->actingAs($owner)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertNotFound();

    expect($notification->fresh()?->read_at)->toBeNull();
});

test('an already read notification keeps its original read time', function () {
    $owner = makeNotificationOwner();
    $notification = makeNotificationRow($owner, [
        'read_at' => now()->subDay(),
    ]);

    $original = $notification->fresh()?->read_at?->toIso8601String();

    $this->actingAs($owner)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()?->read_at?->toIso8601String())->toBe($original);
});

test('a kost notification redirects to the owner kost list', function () {
    $owner = makeNotificationOwner();
    $notification = makeNotificationRow($owner, [
        'reference_type' => 'kost',
        'reference_id' => Str::uuid()->toString(),
    ]);

    $this->actingAs($owner)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('owner.kosts.index'));
});

test('a notification without a reference returns to the notification page', function () {
    $owner = makeNotificationOwner();
    $notification = makeNotificationRow($owner, [
        'reference_type' => null,
        'reference_id' => null,
    ]);

    $this->actingAs($owner)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('notifications.index'));
});

test('a notification with an unknown reference returns to the notification page', function () {
    $owner = makeNotificationOwner();
    $notification = makeNotificationRow($owner, [
        'reference_type' => 'complaint',
        'reference_id' => Str::uuid()->toString(),
    ]);

    $this->actingAs($owner)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('notifications.index'));
});

test('marking all as read only touches the signed-in user notifications', function () {
    $owner = makeNotificationOwner();
    $other = makeNotificationOwner();

    $first = makeNotificationRow($owner);
    $second = makeNotificationRow($owner);
    $alreadyRead = makeNotificationRow($owner, ['read_at' => now()->subDay()]);
    $otherNotification = makeNotificationRow($other);

    $originalReadAt = $alreadyRead->fresh()?->read_at?->toIso8601String();

    $this->actingAs($owner)
        ->post(route('notifications.readAll'))
        ->assertRedirect(route('notifications.index'));

    expect($first->fresh()?->read_at)->not->toBeNull()
        ->and($second->fresh()?->read_at)->not->toBeNull()
        ->and($alreadyRead->fresh()?->read_at?->toIso8601String())->toBe($originalReadAt)
        ->and($otherNotification->fresh()?->read_at)->toBeNull();
});

test('marking all as read succeeds when nothing is unread', function () {
    $owner = makeNotificationOwner();

    $this->actingAs($owner)
        ->post(route('notifications.readAll'))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHasNoErrors();
});

test('the unread summary counts every unread row and limits the latest list to five', function () {
    $owner = makeNotificationOwner();
    $other = makeNotificationOwner();

    for ($index = 0; $index < 7; $index++) {
        makeNotificationRow($owner, [
            'message' => "Belum dibaca {$index}",
        ], now()->subMinutes(7 - $index));
    }

    makeNotificationRow($owner, [
        'message' => 'Sudah dibaca',
        'read_at' => now(),
    ]);

    makeNotificationRow($other, ['message' => 'Milik orang lain']);

    $this->actingAs($owner)
        ->get(route('notifications.unread'))
        ->assertOk()
        ->assertJsonPath('count', 7)
        ->assertJsonCount(5, 'latest')
        ->assertJsonPath('latest.0.message', 'Belum dibaca 6')
        ->assertJsonPath('latest.4.message', 'Belum dibaca 2')
        ->assertJsonPath('latest.0.read_at', null);
});

test('a customer opens the notification page and sees only their own complaint notification', function () {
    $customer = makeNotificationUser('customer');
    $other = makeNotificationUser('customer');

    makeNotificationRow($customer, [
        'type' => 'aduan_diperbarui',
        'message' => 'Aduan Anda diperbarui menjadi diproses.',
        'reference_type' => 'complaint',
        'reference_id' => Str::uuid()->toString(),
    ], now()->subMinute());
    makeNotificationRow($other, ['message' => 'Milik customer lain']);

    $this->actingAs($customer)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('notifications.data', 1)
            ->where('notifications.data.0.type', 'aduan_diperbarui')
            ->where('notifications.data.0.message', 'Aduan Anda diperbarui menjadi diproses.')
            ->where('unread_count', 1)
        );
});

test('the unread summary is empty when the user has nothing unread', function () {
    $owner = makeNotificationOwner();

    $this->actingAs($owner)
        ->get(route('notifications.unread'))
        ->assertOk()
        ->assertJsonPath('count', 0)
        ->assertJsonCount(0, 'latest');
});
