<?php

use App\Models\Notification;

require_once __DIR__.'/../Complaint/helpers.php';

test('a complaint notification redirects to its complaint detail', function () {
    $customer = complaintCustomer();
    $complaint = complaintRow($customer);

    $notification = Notification::create([
        'user_id' => $customer->id,
        'type' => 'aduan_diperbarui',
        'message' => "Aduan \"{$complaint->title}\" diperbarui menjadi diproses.",
        'reference_type' => 'complaint',
        'reference_id' => $complaint->id,
    ]);

    $this->actingAs($customer)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('complaints.show', $complaint));

    expect($notification->fresh()?->read_at)->not->toBeNull();
});

test('a complaint notification for a missing complaint returns to the inbox', function () {
    $customer = complaintCustomer();

    $notification = Notification::create([
        'user_id' => $customer->id,
        'type' => 'aduan_diperbarui',
        'message' => 'Aduan diperbarui.',
        'reference_type' => 'complaint',
        'reference_id' => fake()->uuid(),
    ]);

    $this->actingAs($customer)
        ->post(route('notifications.read'), ['notification' => $notification->id])
        ->assertRedirect(route('notifications.index'));
});
