<?php

namespace Database\Seeders;

use App\Models\Specification;
use Illuminate\Database\Seeder;

class SpecificationSeeder extends Seeder
{
    /**
     * Seed the room specifications master data.
     */
    public function run(): void
    {
        $specifications = [
            ['name' => 'Luas Kamar', 'input_type' => 'number', 'unit' => 'm2', 'options' => null],
            [
                'name' => 'Daya Listrik',
                'input_type' => 'number',
                'unit' => 'VA',
                'options' => ['450', '900', '1300', '2200'],
            ],
            ['name' => 'Jumlah Penghuni', 'input_type' => 'number', 'unit' => 'orang', 'options' => null],
            ['name' => 'Kamar Mandi Dalam', 'input_type' => 'boolean', 'unit' => null, 'options' => null],
            ['name' => 'Perabot', 'input_type' => 'text', 'unit' => null, 'options' => null],
        ];

        foreach ($specifications as $specification) {
            Specification::updateOrCreate(
                ['name' => $specification['name']],
                $specification,
            );
        }
    }
}
