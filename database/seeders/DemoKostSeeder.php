<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Kost;
use App\Models\Rule;
use App\Models\Specification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoKostSeeder extends Seeder
{
    /**
     * Provide an approved kost with two room types so owner room type
     * management can be exercised without waiting for Admin verification.
     */
    public function run(): void
    {
        $ownerId = User::query()
            ->where('email', 'pemilik@example.com')
            ->whereHas('role', fn (Builder $query) => $query->where('name', 'pemilik_kost'))
            ->value('id');

        $adminId = User::query()
            ->where('email', 'admin@example.com')
            ->whereHas('role', fn (Builder $query) => $query->where('name', 'admin'))
            ->value('id');

        if (! is_string($ownerId) || ! is_string($adminId)) {
            throw new RuntimeException('DemoKostSeeder requires the seeded owner and admin users.');
        }

        $kost = Kost::create([
            'owner_id' => $ownerId,
            'reviewed_by' => $adminId,
            'name' => 'Kost Melati Demo',
            'address' => 'Jl. Melati No. 12, Bandung',
            'city' => 'Bandung',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'type' => 'campur',
            'description' => 'Kost contoh dengan dua tipe kamar untuk mencoba pengelolaan tipe kamar.',
            'status' => 'disetujui',
            'reviewed_at' => now(),
        ]);

        $facilityIds = Facility::query()
            ->where('scope', 'kamar')
            ->orderBy('name')
            ->limit(2)
            ->pluck('id')
            ->all();

        $ruleIds = Rule::query()
            ->where('scope', 'kamar')
            ->orderBy('name')
            ->limit(1)
            ->pluck('id')
            ->all();

        $specifications = Specification::query()->orderBy('name')->get();

        foreach ([
            ['name' => 'Kamar AC', 'status' => 'aktif', 'price' => 1500000],
            ['name' => 'Kamar tanpa AC', 'status' => 'nonaktif', 'price' => 1000000],
        ] as $definition) {
            $roomType = $kost->roomTypes()->create([
                'name' => $definition['name'],
                'price_per_month' => $definition['price'],
                'total_rooms' => 5,
                'available_rooms' => 3,
                'notes' => 'Data contoh untuk pengelolaan tipe kamar.',
                'status' => $definition['status'],
            ]);

            $roomType->facilities()->sync($facilityIds);
            $roomType->rules()->sync($ruleIds);

            $values = [];

            foreach ($specifications as $specification) {
                $options = $specification->options ?? [];

                $values[$specification->id] = [
                    'value' => $options !== []
                        ? $options[0]
                        : match ($specification->input_type) {
                            'boolean' => '1',
                            'number' => '12',
                            default => 'Lengkap',
                        },
                ];
            }

            $roomType->specifications()->sync($values);
        }
    }
}
