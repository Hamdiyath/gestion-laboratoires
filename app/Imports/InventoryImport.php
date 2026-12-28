<?php

namespace App\Imports;

use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Models\Unit;
use App\Services\Audit\ActionLogger;
use App\Services\InventoryAccess;
use App\Services\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class InventoryImport implements ToCollection, WithHeadingRow
{
    public const HEADINGS = [
        'equipment' => [
            'laboratory_code', 'inventory_code', 'name', 'price', 'manufacturer', 'model',
            'manufacture_year', 'specifications', 'educational_use', 'location', 'status', 'acquired_at',
        ],
        'consumables' => ['laboratory_code', 'name', 'unit', 'quantity', 'alert_threshold', 'expires_at'],
    ];

    public int $imported = 0;

    public array $errors = [];

    public function __construct(private string $type) {}

    public function collection(Collection $rows)
    {
        if ($rows->isEmpty()) {
            $this->errors[] = ['line' => 1, 'messages' => ['Le fichier ne contient aucune ligne.']];

            return;
        }

        foreach ($rows as $index => $row) {
            $data = collect($row)->only(self::HEADINGS[$this->type])
                ->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)
                ->all();

            if (count(array_filter($data, fn ($v) => $v !== null)) === 0) {
                continue;
            }

            foreach (['acquired_at', 'expires_at'] as $key) {
                if (isset($data[$key]) && is_numeric($data[$key])) {
                    $data[$key] = Date::excelToDateTimeObject($data[$key])->format('Y-m-d');
                }
            }

            foreach (['laboratory_code', 'inventory_code', 'name', 'model', 'unit'] as $key) {
                if (isset($data[$key])) {
                    $data[$key] = (string) $data[$key];
                }
            }

            $lab = Laboratory::where('code', $data['laboratory_code'] ?? null)->first();

            if (! $lab || ! app(InventoryAccess::class)->allows($lab->id)) {
                $this->errors[] = ['line' => $index + 2, 'messages' => ['Code de laboratoire inconnu ou non autorisé.']];

                continue;
            }

            unset($data['laboratory_code']);
            $data['laboratory_id'] = $lab->id;

            $this->type === 'equipment' ? $this->equipment($data, $index + 2) : $this->consumable($data, $index + 2);
        }
    }

    private function equipment(array $data, int $line): void
    {
        $data['status'] ??= 'in_service';
        $validator = Validator::make($data, Equipment::rules());

        if ($validator->fails()) {
            $this->errors[] = ['line' => $line, 'messages' => $validator->errors()->all()];

            return;
        }

        $item = Equipment::create($validator->validated());
        app(ActionLogger::class)->record('import', 'inventory', $item, null, $item->toArray());
        $this->imported++;
    }

    private function consumable(array $data, int $line): void
    {
        $validator = Validator::make($data, [
            'laboratory_id' => 'required|integer',
            'name' => 'required|string|max:255',
            'unit' => 'required|string|exists:units,name',
            'quantity' => 'nullable|numeric|min:0|max:999999999',
            'alert_threshold' => 'nullable|numeric|min:0|max:999999999',
            'expires_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            $this->errors[] = ['line' => $line, 'messages' => $validator->errors()->all()];

            return;
        }

        $data['alert_threshold'] ??= 0;
        $data['unit_id'] = Unit::where('name', $data['unit'])->value('id');

        if (Consumable::where(collect($data)->only('laboratory_id', 'name', 'unit_id')->all())->exists()) {
            $this->errors[] = ['line' => $line, 'messages' => ['Doublon : ce consommable existe déjà.']];

            return;
        }

        DB::transaction(function () use ($data) {
            $item = Consumable::create($data);
            app(ActionLogger::class)->record('import', 'inventory', $item, null, $item->toArray());

            if (($data['quantity'] ?? 0) > 0) {
                app(StockService::class)->move($item->id, 'entry', (float) $data['quantity'], null, 'Import Excel');
            }
        });
        $this->imported++;
    }
}
