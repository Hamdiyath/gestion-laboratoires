<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'pièce', 'symbol' => 'pce'],
            ['name' => 'mètre', 'symbol' => 'm'],
            ['name' => 'rouleau', 'symbol' => 'rouleau'],
            ['name' => 'kilogramme', 'symbol' => 'kg'],
            ['name' => 'litre', 'symbol' => 'L'],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                ['name' => $unit['name']],
                ['symbol' => $unit['symbol'], 'is_active' => true],
            );
        }
    }
}
