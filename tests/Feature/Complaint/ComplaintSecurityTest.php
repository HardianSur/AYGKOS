<?php

use App\Support\PrivateFileUrl;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    Storage::fake('local');
});

test('a complaint attachment needs a signed link', function () {
    $customer = complaintCustomer();
    $complaint = complaintRow($customer);
    $path = "complaints/{$complaint->id}/bukti.jpg";

    Storage::disk('local')->put($path, 'isi berkas');

    $this->get("/storage/{$path}")->assertForbidden();

    $this->get(PrivateFileUrl::for($path))->assertOk();
});

test('the public storage path does not expose another user complaint file', function () {
    $owner = complaintCustomer();
    $complaint = complaintRow($owner);
    $path = "complaints/{$complaint->id}/rahasia.jpg";

    Storage::disk('local')->put($path, 'isi berkas');

    $this->actingAs(complaintCustomer())
        ->get("/storage/{$path}")
        ->assertForbidden();
});

test('another user cannot read the complaint detail or its attachments', function () {
    $owner = complaintCustomer();
    $complaint = complaintRow($owner);

    $this->actingAs(complaintCustomer())
        ->getJson(route('complaints.show', $complaint))
        ->assertForbidden();
});
