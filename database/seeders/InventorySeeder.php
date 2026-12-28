<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Models\Unit;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/** Données d'essai. Lancer d'abord : php artisan db:seed */
class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $department = Department::firstOrCreate(['code' => 'GE'], ['name' => 'Génie électrique']);
        $lab = Laboratory::firstOrCreate(['code' => 'LAB-TEST'], ['department_id' => $department->id, 'name' => 'Laboratoire de test']);

        Equipment::firstOrCreate(['inventory_code' => 'MOT-001'], [
            'laboratory_id' => $lab->id,
            'category_id' => Category::firstOrCreate(['name' => 'Moteurs', 'type' => 'equipment'])->id,
            'name' => 'Moteur asynchrone',
            'price' => 150000,
        ]);

        $wire = Consumable::firstOrCreate(
            ['laboratory_id' => $lab->id, 'name' => 'Fil électrique', 'unit_id' => Unit::where('name', 'rouleau')->firstOrFail()->id],
            ['category_id' => Category::firstOrCreate(['name' => 'Câblage', 'type' => 'consumable'])->id, 'alert_threshold' => 5]
        );

        if ($wire->wasRecentlyCreated) {
            app(StockService::class)->move($wire->id, 'entry', 20);
        }
    }
}
