<?php

namespace Database\Factories;

use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Favorite>
 */
class FavoriteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'room_type_id' => fn (): string => $this->roomType()->id,
        ];
    }

    /**
     * Tipe kamar milik satu kost publik agar favorit default valid.
     */
    private function roomType(): RoomType
    {
        $owner = User::factory()->create([
            'role_id' => Role::firstOrCreate(['name' => 'pemilik_kost'])->id,
            'whatsapp_number' => fake()->unique()->numerify('628##########'),
            'whatsapp_verified_at' => now(),
        ]);

        $kost = Kost::create([
            'owner_id' => $owner->id,
            'name' => 'Kost '.fake()->unique()->word(),
            'address' => 'Jl. Contoh No. 1',
            'city' => 'Bandung',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'type' => 'campur',
            'status' => 'disetujui',
        ]);

        return $kost->roomTypes()->create([
            'name' => 'Kamar '.fake()->unique()->word(),
            'price_per_month' => 900000,
            'total_rooms' => 4,
            'available_rooms' => 2,
            'status' => 'aktif',
        ]);
    }
}
