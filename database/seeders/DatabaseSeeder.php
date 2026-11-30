<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            FacilitySeeder::class,
            RuleSeeder::class,
            SpecificationSeeder::class,
        ]);

        User::query()->updateOrCreate([
            'email' => 'admin@example.com',
        ], [
            'name' => 'Admin User',
            'password' => Hash::make('password'),
            'role_id' => Role::where('name', 'admin')->value('id'),
        ]);

        User::query()->updateOrCreate([
            'email' => 'pemilik@example.com',
        ], [
            'name' => 'Pemilik User',
            'password' => Hash::make('password'),
            'whatsapp_number' => '08123456789',
            'whatsapp_verified_at' => now(),
            'role_id' => Role::where('name', 'pemilik_kost')->value('id'),
        ]);

        User::query()->updateOrCreate([
            'email' => 'customer@example.com',
        ], [
            'name' => 'Customer User',
            'password' => Hash::make('password'),
            'role_id' => Role::where('name', 'customer')->value('id'),
        ]);
    }
}
