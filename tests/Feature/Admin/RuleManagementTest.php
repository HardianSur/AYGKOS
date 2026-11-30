<?php

use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\Rule;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 */
function ruleUserWithRole(string $roleName, array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role_id' => Role::where('name', $roleName)->value('id'),
    ], $attributes));
}

function ruleTestKost(): Kost
{
    return Kost::create([
        'owner_id' => User::factory()->create()->id,
        'name' => 'Kost Melati',
        'address' => 'Jl. Contoh 1',
        'city' => 'Bandung',
        'latitude' => -6.9,
        'longitude' => 107.6,
        'type' => 'putra',
    ]);
}

function ruleTestRoomType(Kost $kost): RoomType
{
    return RoomType::create([
        'kost_id' => $kost->id,
        'name' => 'Kamar AC',
        'price_per_month' => 900000,
        'total_rooms' => 5,
        'available_rooms' => 3,
    ]);
}

test('customers and kost owners cannot manage rules', function () {
    $customer = ruleUserWithRole('customer');
    $owner = ruleUserWithRole('pemilik_kost', [
        'whatsapp_number' => '6281234567890',
        'whatsapp_verified_at' => now(),
    ]);
    $rule = Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);

    foreach ([$customer, $owner] as $user) {
        $this->actingAs($user)->get(route('admin.rules.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.rules.store'), [
            'name' => 'Tamu dilarang menginap',
            'scope' => 'kamar',
            'icon' => 'moon',
        ])->assertForbidden();
        $this->actingAs($user)->put(route('admin.rules.update', $rule), [
            'name' => 'Dilarang merokok',
            'scope' => 'kost',
            'icon' => 'cigarette-off',
        ])->assertForbidden();
        $this->actingAs($user)->delete(route('admin.rules.destroy', $rule))->assertForbidden();
    }
});

test('an admin can add a rule and its name is normalized', function () {
    $admin = ruleUserWithRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.rules.store'), [
            'name' => '  Tamu   Dilarang  Menginap  ',
            'scope' => 'kamar',
            'icon' => 'moon',
        ])
        ->assertRedirect(route('admin.rules.index'));

    expect(Rule::where('name', 'Tamu Dilarang Menginap')->value('icon'))->toBe('moon');
});

test('an admin can change the name, icon, and scope of an unused rule', function () {
    $admin = ruleUserWithRole('admin');
    $rule = Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);

    $this->actingAs($admin)
        ->put(route('admin.rules.update', $rule), [
            'name' => 'Dilarang merokok di kamar',
            'scope' => 'kamar',
            'icon' => 'cigarette-off',
        ])
        ->assertRedirect(route('admin.rules.index'));

    expect($rule->fresh())
        ->name->toBe('Dilarang merokok di kamar')
        ->scope->toBe('kamar')
        ->icon->toBe('cigarette-off');
});

test('an admin can delete a rule without users', function () {
    $admin = ruleUserWithRole('admin');
    $rule = Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);

    $this->actingAs($admin)
        ->delete(route('admin.rules.destroy', $rule))
        ->assertRedirect(route('admin.rules.index'));

    expect(Rule::find($rule->id))->toBeNull();
});

test('deleting a used rule is rejected with its users', function () {
    $admin = ruleUserWithRole('admin');

    $kostRule = Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);
    $kost = ruleTestKost();
    $kost->kostRules()->attach($kostRule->id);

    $roomRule = Rule::create(['name' => 'Hanya untuk satu orang', 'scope' => 'kamar']);
    $roomType = ruleTestRoomType($kost);
    $roomType->rules()->attach($roomRule->id);

    $this->actingAs($admin)
        ->from(route('admin.rules.index'))
        ->delete(route('admin.rules.destroy', $kostRule))
        ->assertRedirect(route('admin.rules.index'))
        ->assertSessionHasErrors('rule');

    expect(Rule::find($kostRule->id))->not->toBeNull()
        ->and(session('errors')->first('rule'))->toContain('Kost Melati');

    $this->actingAs($admin)
        ->from(route('admin.rules.index'))
        ->delete(route('admin.rules.destroy', $roomRule))
        ->assertSessionHasErrors('rule');

    expect(Rule::find($roomRule->id))->not->toBeNull()
        ->and(session('errors')->first('rule'))->toContain('Kamar AC');
});

test('changing the scope of a used rule is rejected', function () {
    $admin = ruleUserWithRole('admin');
    $rule = Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);
    ruleTestKost()->kostRules()->attach($rule->id);

    $this->actingAs($admin)
        ->from(route('admin.rules.index'))
        ->put(route('admin.rules.update', $rule), [
            'name' => 'Dilarang merokok',
            'scope' => 'kamar',
            'icon' => 'cigarette-off',
        ])
        ->assertSessionHasErrors('scope');

    expect($rule->fresh()->scope)->toBe('kost');
});

test('a soft-deleted kost keeps its assigned rule in use', function () {
    $admin = ruleUserWithRole('admin');
    $rule = Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);
    $kost = ruleTestKost();
    $kost->kostRules()->attach($rule->id);
    $kost->delete();

    $this->actingAs($admin)
        ->from(route('admin.rules.index'))
        ->put(route('admin.rules.update', $rule), [
            'name' => 'Dilarang merokok',
            'scope' => 'kamar',
            'icon' => 'cigarette-off',
        ])
        ->assertSessionHasErrors('scope');

    expect($rule->fresh()->scope)->toBe('kost')
        ->and(session('errors')->first('scope'))->toContain('Kost Melati');
});

test('a soft-deleted room type keeps its assigned rule in use', function () {
    $admin = ruleUserWithRole('admin');
    $kost = ruleTestKost();
    $rule = Rule::create(['name' => 'Hanya untuk satu orang', 'scope' => 'kamar']);
    $roomType = ruleTestRoomType($kost);
    $roomType->rules()->attach($rule->id);
    $roomType->delete();

    $this->actingAs($admin)
        ->from(route('admin.rules.index'))
        ->put(route('admin.rules.update', $rule), [
            'name' => 'Hanya untuk satu orang',
            'scope' => 'kost',
            'icon' => 'user',
        ])
        ->assertSessionHasErrors('scope');

    expect($rule->fresh()->scope)->toBe('kamar')
        ->and(session('errors')->first('scope'))->toContain('Kamar AC');
});

test('duplicate rule names are rejected on the name column', function (string $name) {
    $admin = ruleUserWithRole('admin');
    Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost']);

    $this->actingAs($admin)
        ->from(route('admin.rules.index'))
        ->post(route('admin.rules.store'), [
            'name' => $name,
            'scope' => 'kost',
            'icon' => 'cigarette-off',
        ])
        ->assertSessionHasErrors('name');
})->with([
    'same spelling' => ['Dilarang merokok'],
    'different letter case' => ['dilarang MEROKOK'],
]);

test('a rule needs an icon in slug form', function (mixed $icon) {
    $admin = ruleUserWithRole('admin');

    $this->actingAs($admin)
        ->from(route('admin.rules.index'))
        ->post(route('admin.rules.store'), [
            'name' => 'Dilarang merokok',
            'scope' => 'kost',
            'icon' => $icon,
        ])
        ->assertSessionHasErrors('icon');

    expect(Rule::query()->count())->toBe(0);
})->with([
    'missing' => [null],
    'with spaces' => ['Dilarang Merokok'],
    'with a slash' => ['cigarette/off'],
    'too long' => [str_repeat('a', 65)],
]);

test('a scope outside the two values is rejected', function () {
    $admin = ruleUserWithRole('admin');

    $this->actingAs($admin)
        ->from(route('admin.rules.index'))
        ->post(route('admin.rules.store'), [
            'name' => 'Dilarang merokok',
            'scope' => 'umum',
            'icon' => 'cigarette-off',
        ])
        ->assertSessionHasErrors('scope');
});

test('the rule list carries icon, scope, and usage counts', function () {
    $admin = ruleUserWithRole('admin');
    $used = Rule::create(['name' => 'Dilarang merokok', 'scope' => 'kost', 'icon' => 'cigarette-off']);
    ruleTestKost()->kostRules()->attach($used->id);
    Rule::create(['name' => 'A Bebas', 'scope' => 'kamar', 'icon' => 'moon']);

    $this->actingAs($admin)
        ->get(route('admin.rules.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/rules/index')
            ->has('rules', 2)
            ->where('rules.0.name', 'A Bebas')
            ->where('rules.0.scope', 'kamar')
            ->where('rules.0.icon', 'moon')
            ->where('rules.0.kost_count', 0)
            ->where('rules.0.room_type_count', 0)
            ->where('rules.1.name', 'Dilarang merokok')
            ->where('rules.1.icon', 'cigarette-off')
            ->where('rules.1.kost_count', 1)
            ->where('rules.1.room_type_count', 0)
        );
});

test('the rule list counts soft-deleted kost and room type assignments', function () {
    $admin = ruleUserWithRole('admin');

    $kostRule = Rule::create(['name' => 'Aturan kost terhapus', 'scope' => 'kost']);
    $kost = ruleTestKost();
    $kost->kostRules()->attach($kostRule->id);
    $kost->delete();

    $roomRule = Rule::create(['name' => 'Aturan tipe kamar terhapus', 'scope' => 'kamar']);
    $roomType = ruleTestRoomType(ruleTestKost());
    $roomType->rules()->attach($roomRule->id);
    $roomType->delete();

    $this->actingAs($admin)
        ->get(route('admin.rules.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/rules/index')
            ->has('rules', 2)
            ->where('rules.0.name', 'Aturan kost terhapus')
            ->where('rules.0.kost_count', 1)
            ->where('rules.0.room_type_count', 0)
            ->where('rules.1.name', 'Aturan tipe kamar terhapus')
            ->where('rules.1.kost_count', 0)
            ->where('rules.1.room_type_count', 1)
        );
});
