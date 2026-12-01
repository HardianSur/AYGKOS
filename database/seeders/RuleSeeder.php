<?php

namespace Database\Seeders;

use App\Models\Rule;
use Illuminate\Database\Seeder;

class RuleSeeder extends Seeder
{
    /**
     * Seed the rules master data.
     */
    public function run(): void
    {
        $rules = [
            ['name' => 'Tidak boleh membawa hewan peliharaan', 'scope' => 'kost', 'icon' => 'paw-print'],
            ['name' => 'Dilarang merokok di dalam kamar', 'scope' => 'kost', 'icon' => 'cigarette-off'],
            ['name' => 'Jam tamu maksimal 22.00', 'scope' => 'kost', 'icon' => 'clock'],
            ['name' => 'Pembayaran sewa paling lambat tanggal 5', 'scope' => 'kost', 'icon' => 'calendar-clock'],
            ['name' => 'Hanya untuk satu orang', 'scope' => 'kamar', 'icon' => 'user'],
            ['name' => 'Dilarang memasak di kamar', 'scope' => 'kamar', 'icon' => 'cooking-pot'],
            ['name' => 'Tamu dilarang menginap', 'scope' => 'kamar', 'icon' => 'moon'],
        ];

        foreach ($rules as $rule) {
            $existing = Rule::query()
                ->whereRaw('lower(name) = lower(?)', [$rule['name']])
                ->first();

            if ($existing === null) {
                Rule::create($rule);

                continue;
            }

            $existing->update([
                'name' => $rule['name'],
                'icon' => $rule['icon'],
            ]);
        }
    }
}
