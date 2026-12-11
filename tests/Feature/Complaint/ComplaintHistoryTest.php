<?php

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

test('the complaint history only lists the signed-in user rows newest first', function () {
    $customer = complaintCustomer();
    $other = complaintCustomer();

    $old = complaintRow($customer, ['title' => 'Aduan lama']);
    $old->forceFill(['created_at' => now()->subDay()])->save();

    $new = complaintRow($customer, ['title' => 'Aduan baru']);

    complaintRow($other, ['title' => 'Aduan orang lain']);

    $this->actingAs($customer)
        ->get(route('complaints.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/complaints/index')
            ->has('complaints.data', 2)
            ->where('complaints.data.0.id', $new->id)
            ->where('complaints.data.0.title', 'Aduan baru')
            ->where('complaints.data.1.id', $old->id)
        );
});

test('the owner history uses the owner page component', function () {
    $owner = complaintOwner();
    complaintRow($owner);

    $this->actingAs($owner)
        ->get(route('complaints.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('owner/complaints/index'));
});

test('the history paginates ten rows per page', function () {
    $customer = complaintCustomer();

    for ($index = 0; $index < 11; $index++) {
        complaintRow($customer);
    }

    $this->actingAs($customer)
        ->get(route('complaints.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 10)
            ->where('complaints.total', 11)
            ->where('complaints.last_page', 2)
        );

    $this->actingAs($customer)
        ->get(route('complaints.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 1)
            ->where('complaints.current_page', 2)
        );
});

test('the detail shows the complaint, the room type, the response, and signed attachments', function () {
    $customer = complaintCustomer();
    $admin = complaintAdmin();
    $owner = complaintOwner();
    $kost = complaintKost($owner);
    $roomType = complaintRoomType($kost, ['name' => 'Kamar AC']);
    $complaint = complaintRow($customer, [
        'category' => 'laporan_kost',
        'kost_id' => $kost->id,
        'room_type_id' => $roomType->id,
        'title' => 'Kost tidak sesuai foto',
        'description' => 'Foto kamar berbeda dengan kondisi sebenarnya.',
        'status' => 'selesai',
        'admin_response' => 'Kost sudah diperiksa dan pemilik diberi sanksi.',
        'handled_by' => $admin->id,
        'responded_at' => now(),
    ]);

    $complaint->attachments()->create([
        'file_path' => "complaints/{$complaint->id}/bukti.jpg",
        'original_name' => 'bukti.jpg',
    ]);

    $this->actingAs($customer)
        ->get(route('complaints.show', $complaint))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/complaints/show')
            ->where('complaint.title', 'Kost tidak sesuai foto')
            ->where('complaint.status', 'selesai')
            ->where('complaint.room.name', 'Kamar AC')
            ->where('complaint.admin_response', 'Kost sudah diperiksa dan pemilik diberi sanksi.')
            ->has('complaint.attachments', 1)
            ->where('complaint.attachments.0.name', 'bukti.jpg')
            ->where('complaint.attachments.0.url', fn (string $url) => str_contains($url, 'signature='))
        );
});

test('a complaint owned by another user is forbidden', function () {
    $customer = complaintCustomer();
    $other = complaintCustomer();
    $complaint = complaintRow($other);

    $this->actingAs($customer)
        ->getJson(route('complaints.show', $complaint))
        ->assertForbidden();
});

test('there is no route to update or delete a complaint', function () {
    $complaintRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_starts_with((string) $route->getName(), 'complaints.'));

    expect($complaintRoutes)->not->toBeEmpty();

    foreach ($complaintRoutes as $route) {
        foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
            expect($route->methods())->not->toContain($method);
        }
    }
});
