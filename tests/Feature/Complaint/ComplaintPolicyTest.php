<?php

use App\Models\Complaint;
use Illuminate\Support\Facades\Gate;

require_once __DIR__.'/helpers.php';

test('customer and owner may submit complaints while admin may not', function () {
    $customer = complaintCustomer();
    $owner = complaintOwner();
    $admin = complaintAdmin();

    expect(Gate::forUser($customer)->allows('create', Complaint::class))->toBeTrue()
        ->and(Gate::forUser($customer)->allows('viewAny', Complaint::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('create', Complaint::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', Complaint::class))->toBeFalse();
});

test('an unverified or inactive customer is rejected', function () {
    $unverified = complaintCustomer(['email_verified_at' => null]);
    $inactive = complaintCustomer(['is_active' => false]);

    expect(Gate::forUser($unverified)->allows('create', Complaint::class))->toBeFalse()
        ->and(Gate::forUser($inactive)->allows('create', Complaint::class))->toBeFalse();
});

test('an unverified owner is rejected', function () {
    $owner = complaintOwner(['whatsapp_verified_at' => null]);

    expect(Gate::forUser($owner)->allows('create', Complaint::class))->toBeFalse();
});

test('admin abilities require an active verified admin', function () {
    $admin = complaintAdmin();
    $unverified = complaintAdmin(['email_verified_at' => null]);
    $inactive = complaintAdmin(['is_active' => false]);
    $customer = complaintCustomer();

    foreach (['viewAnyAsAdmin', 'viewAsAdmin', 'respondAsAdmin'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, Complaint::class))->toBeTrue()
            ->and(Gate::forUser($unverified)->allows($ability, Complaint::class))->toBeFalse()
            ->and(Gate::forUser($inactive)->allows($ability, Complaint::class))->toBeFalse()
            ->and(Gate::forUser($customer)->allows($ability, Complaint::class))->toBeFalse();
    }
});

test('a complaint may be viewed only by its owner', function () {
    $owner = complaintCustomer();
    $other = complaintCustomer();
    $complaint = complaintRow($owner);

    expect(Gate::forUser($owner)->allows('view', $complaint))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $complaint))->toBeFalse();
});
