<?php

namespace App\Enums;

use App\Http\Requests\ConsumableRequest;
use App\Http\Requests\EquipmentRequest;
use App\Models\Consumable;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Model;

/**
 * The two inventories and the columns of their Excel files (import template and export).
 */
enum InventoryKind: string
{
    case Equipment = 'equipment';
    case Consumables = 'consumables';

    public function label(): string
    {
        return match ($this) {
            self::Equipment => 'Matériel durable',
            self::Consumables => 'Consommables',
        };
    }

    /**
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this) {
            self::Equipment => Equipment::class,
            self::Consumables => Consumable::class,
        };
    }

    /**
     * Imported columns, in file order: attribute => header shown in the file.
     *
     * @return array<string, string>
     */
    public function columns(): array
    {
        return match ($this) {
            self::Equipment => [
                'inventory_code' => 'Code d\'inventaire',
                'name' => 'Nom',
                'category' => 'Catégorie',
                'manufacturer' => 'Fabricant',
                'model' => 'Modèle',
                'manufacture_year' => 'Année de fabrication',
                'serial_number' => 'Numéro de série',
                'specifications' => 'Caractéristiques techniques',
                'educational_use' => 'Utilité pédagogique',
                'location' => 'Emplacement',
                'acquired_on' => 'Date d\'acquisition',
            ],
            self::Consumables => [
                'name' => 'Nom',
                'category' => 'Catégorie',
                'quantity' => 'Quantité',
                'unit' => 'Unité',
                'alert_threshold' => 'Seuil d\'alerte',
                'expires_on' => 'Date de péremption',
                'location' => 'Emplacement',
            ],
        };
    }

    /**
     * Validation rules for one imported row.
     *
     * @return array<string, array<mixed>>
     */
    public function rowRules(): array
    {
        return match ($this) {
            self::Equipment => EquipmentRequest::fieldRules(),
            self::Consumables => ConsumableRequest::fieldRules(),
        };
    }

    /**
     * The column that must be unique, inside the file and in the database.
     */
    public function uniqueColumn(): ?string
    {
        return match ($this) {
            self::Equipment => 'inventory_code',
            self::Consumables => null,
        };
    }

    /**
     * The example line of the import template.
     *
     * @return list<string|int|float>
     */
    public function exampleRow(): array
    {
        return match ($this) {
            self::Equipment => ['INV-00125', 'Oscilloscope numérique', 'Mesure', 'Tektronix', 'TBS1052C', 2021, 'C012345', '2 voies, 50 MHz', 'TP d\'électronique analogique', 'Armoire 3', '15/09/2022'],
            self::Consumables => ['Fil de cuivre 1,5 mm²', 'Câblage', 100, 'm', 20, '', 'Étagère 2'],
        };
    }

    public function fileName(string $suffix): string
    {
        $base = match ($this) {
            self::Equipment => 'materiel-durable',
            self::Consumables => 'consommables',
        };

        return "{$base}-{$suffix}.xlsx";
    }
}
