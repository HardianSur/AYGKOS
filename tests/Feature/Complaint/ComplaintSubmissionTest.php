<?php

use App\Actions\Complaint\SubmitComplaint;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    Storage::fake('local');
});

test('validation rejects an unknown category, empty title, and long description', function () {
    $customer = complaintCustomer();

    $this->actingAs($customer)
        ->from(route('complaints.create'))
        ->post(route('complaints.store'), complaintPayload(['category' => 'kendala_teknis']))
        ->assertSessionHasErrors('category');

    $this->actingAs($customer)
        ->from(route('complaints.create'))
        ->post(route('complaints.store'), complaintPayload(['title' => '']))
        ->assertSessionHasErrors('title');

    $this->actingAs($customer)
        ->from(route('complaints.create'))
        ->post(route('complaints.store'), complaintPayload(['description' => str_repeat('a', 5001)]))
        ->assertSessionHasErrors('description');
});

test('a laporan_kost needs a catalog kost', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();

    $this->actingAs($customer)
        ->from(route('complaints.create'))
        ->post(route('complaints.store'), complaintPayload(['category' => 'laporan_kost']))
        ->assertSessionHasErrors('kost_id');

    $pending = complaintKost($owner, ['status' => 'menunggu_verifikasi']);
    $inactiveOwner = complaintOwner(['is_active' => false]);
    $inactive = complaintKost($inactiveOwner);

    foreach ([$pending, $inactive] as $kost) {
        $this->actingAs($customer)
            ->from(route('complaints.create'))
            ->post(route('complaints.store'), complaintPayload([
                'category' => 'laporan_kost',
                'kost_id' => $kost->id,
            ]))
            ->assertSessionHasErrors('kost_id');
    }
});

test('attachments are limited to three files of the allowed size and type', function () {
    $customer = complaintCustomer();

    $files = [];

    for ($index = 0; $index < 4; $index++) {
        $files[] = UploadedFile::fake()->image("file-{$index}.jpg", 200, 200);
    }

    $this->actingAs($customer)
        ->from(route('complaints.create'))
        ->post(route('complaints.store'), complaintPayload(['attachments' => $files]))
        ->assertSessionHasErrors('attachments');

    $this->actingAs($customer)
        ->from(route('complaints.create'))
        ->post(route('complaints.store'), complaintPayload([
            'attachments' => [UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg')],
        ]))
        ->assertSessionHasErrors('attachments.0');

    $this->actingAs($customer)
        ->from(route('complaints.create'))
        ->post(route('complaints.store'), complaintPayload([
            'attachments' => [UploadedFile::fake()->create('dokumen.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
        ]))
        ->assertSessionHasErrors('attachments.0');
});

test('a complaint can be stored without attachments', function () {
    $customer = complaintCustomer();

    $complaint = app(SubmitComplaint::class)->handle($customer, complaintPayload());

    expect($complaint->status)->toBe('baru')
        ->and($complaint->user_id)->toBe($customer->id)
        ->and($complaint->attachments()->count())->toBe(0)
        ->and(ComplaintAttachment::count())->toBe(0);
});

test('three attachments are written to the private complaint directory', function () {
    $customer = complaintCustomer();

    $files = [
        UploadedFile::fake()->image('depan.jpg', 200, 200),
        UploadedFile::fake()->image('dalam.jpg', 200, 200),
        UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ];

    $complaint = app(SubmitComplaint::class)->handle($customer, complaintPayload([
        'attachments' => $files,
    ]));

    expect($complaint->attachments()->count())->toBe(3);

    $attachments = $complaint->attachments;

    foreach ($attachments as $attachment) {
        expect($attachment->file_path)->toStartWith("complaints/{$complaint->id}/");
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    expect($attachments->pluck('original_name')->all())
        ->toBe(['depan.jpg', 'dalam.jpg', 'bukti.pdf']);
});

test('the session user wins over client user_id and status', function () {
    $customer = complaintCustomer();
    $other = complaintCustomer();

    $complaint = app(SubmitComplaint::class)->handle($customer, complaintPayload([
        'user_id' => $other->id,
        'status' => 'selesai',
    ]));

    expect($complaint->user_id)->toBe($customer->id)
        ->and($complaint->status)->toBe('baru');
});

test('a non kost category drops the submitted kost_id', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();

    $complaint = app(SubmitComplaint::class)->handle($customer, complaintPayload([
        'category' => 'kendala_sistem',
        'kost_id' => complaintKost($owner)->id,
    ]));

    expect($complaint->kost_id)->toBeNull();
});

test('a laporan_kost stores the room type that belongs to the kost', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $kost = complaintKost($owner);
    $roomType = complaintRoomType($kost);

    $this->actingAs($customer)
        ->post(route('complaints.store'), complaintPayload([
            'category' => 'laporan_kost',
            'kost_id' => $kost->id,
            'room_type_id' => $roomType->id,
        ]))
        ->assertSessionHasNoErrors();

    $complaint = Complaint::firstOrFail();

    expect($complaint->kost_id)->toBe($kost->id)
        ->and($complaint->room_type_id)->toBe($roomType->id);
});

test('a room type from another kost is rejected', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $kost = complaintKost($owner);
    $otherRoomType = complaintRoomType(complaintKost($owner));

    $this->actingAs($customer)
        ->from(route('complaints.create'))
        ->post(route('complaints.store'), complaintPayload([
            'category' => 'laporan_kost',
            'kost_id' => $kost->id,
            'room_type_id' => $otherRoomType->id,
        ]))
        ->assertSessionHasErrors('room_type_id');

    expect(Complaint::count())->toBe(0);
});

test('a non kost category drops the submitted room_type_id', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $kost = complaintKost($owner);
    $roomType = complaintRoomType($kost);

    $complaint = app(SubmitComplaint::class)->handle($customer, complaintPayload([
        'category' => 'kendala_sistem',
        'kost_id' => $kost->id,
        'room_type_id' => $roomType->id,
    ]));

    expect($complaint->kost_id)->toBeNull()
        ->and($complaint->room_type_id)->toBeNull();
});

test('a failed attachment insert removes the rows and the written files', function () {
    $customer = complaintCustomer();
    $longName = str_repeat('a', 300).'.jpg';

    expect(fn () => app(SubmitComplaint::class)->handle($customer, complaintPayload([
        'attachments' => [UploadedFile::fake()->create($longName, 100, 'image/jpeg')],
    ])))->toThrow(QueryException::class);

    expect(Complaint::count())->toBe(0)
        ->and(ComplaintAttachment::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('guest, admin, customer, and owner get the right complaint form access', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $admin = complaintAdmin();

    auth()->logout();

    $this->get(route('complaints.create'))->assertRedirect(route('login'));

    $this->actingAs($customer)
        ->get(route('complaints.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/complaints/create')
            ->has('categories', 4)
        );

    $this->actingAs($owner)
        ->get(route('complaints.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('owner/complaints/create'));

    $this->actingAs($admin)
        ->getJson(route('complaints.create'))
        ->assertForbidden();
});

test('the create form locks the kost and room type from the query', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $kost = complaintKost($owner, ['name' => 'Kost Melati']);
    $roomType = complaintRoomType($kost, ['name' => 'Kamar AC']);

    $this->actingAs($customer)
        ->get(route('complaints.create', ['kost' => $kost->id, 'room' => $roomType->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locked.kost.id', $kost->id)
            ->where('locked.kost.name', 'Kost Melati')
            ->where('locked.room.id', $roomType->id)
            ->where('locked.room.name', 'Kamar AC')
        );
});

test('the create form ignores a room type that does not belong to the kost', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $kost = complaintKost($owner);
    $otherRoom = complaintRoomType(complaintKost($owner));

    $this->actingAs($customer)
        ->get(route('complaints.create', ['kost' => $kost->id, 'room' => $otherRoom->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('locked', null));
});

test('the kost search returns at most ten catalog rows and needs two characters', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();

    for ($index = 0; $index < 12; $index++) {
        complaintKost($owner, ['name' => "Melati {$index}"]);
    }

    complaintKost($owner, ['name' => 'Melati Menunggu', 'status' => 'menunggu_verifikasi']);

    $this->actingAs($customer)
        ->getJson(route('complaints.kosts', ['q' => 'Melati']))
        ->assertOk()
        ->assertJsonCount(10);

    $this->actingAs($customer)
        ->getJson(route('complaints.kosts', ['q' => 'M']))
        ->assertOk()
        ->assertJsonCount(0);

    $this->actingAs($customer)
        ->getJson(route('complaints.kosts', ['q' => 'MELATI']))
        ->assertOk()
        ->assertJsonCount(10);
});

test('a valid complaint redirects to its detail and is stored', function () {
    $customer = complaintCustomer();

    $this->actingAs($customer)
        ->post(route('complaints.store'), complaintPayload())
        ->assertRedirect(route('complaints.show', Complaint::firstOrFail()));

    expect(Complaint::count())->toBe(1);
});
