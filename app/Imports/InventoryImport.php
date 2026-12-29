<?php

namespace App\Imports;

use App\Models\Category;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Models\Unit;
use App\Services\Audit\ActionLogger;
use App\Services\InventoryAccess;
use App\Services\StockService;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\CSV;
use OpenSpout\Reader\XLSX;
use Throwable;

class InventoryImport
{
    public const HEADINGS = [
        'equipment' => [
            'laboratory_code', 'inventory_code', 'name', 'category', 'price', 'manufacturer', 'model',
            'manufacture_year', 'specifications', 'educational_use', 'location', 'status', 'acquired_at',
        ],
        'consumables' => ['laboratory_code', 'name', 'category', 'unit', 'quantity', 'alert_threshold', 'expires_at'],
    ];

    public int $imported = 0;

    public array $errors = [];

    public function __construct(private string $type) {}

    public function import(UploadedFile $file): void
    {
        try {
            $rows = $this->read($file);
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Fichier illisible. Utilisez un fichier .xlsx ou .csv (UTF-8).']);
        }

        if ($rows === []) {
            $this->errors[] = ['line' => 1, 'messages' => ['Le fichier ne contient aucune ligne.']];

            return;
        }

        foreach ($rows as $line => $row) {
            $data = collect($row)->only(self::HEADINGS[$this->type])
                ->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)
                ->all();

            if (count(array_filter($data, fn ($v) => $v !== null)) === 0) {
                continue;
            }

            foreach (['acquired_at', 'expires_at'] as $key) {
                if (($data[$key] ?? null) instanceof DateTimeInterface) {
                    $data[$key] = $data[$key]->format('Y-m-d');
                } elseif (isset($data[$key]) && is_numeric($data[$key])) {
                    // Numéro de série Excel : jours depuis le 30/12/1899.
                    $data[$key] = (new DateTimeImmutable('1899-12-30'))->modify('+'.(int) $data[$key].' days')->format('Y-m-d');
                }
            }

            foreach (['laboratory_code', 'inventory_code', 'name', 'category', 'model', 'unit'] as $key) {
                if (isset($data[$key])) {
                    $data[$key] = (string) $data[$key];
                }
            }

            $lab = Laboratory::where('code', $data['laboratory_code'] ?? null)->first();

            if (! $lab || ! app(InventoryAccess::class)->allows($lab->id)) {
                $this->errors[] = ['line' => $line, 'messages' => ['Code de laboratoire inconnu ou non autorisé.']];

                continue;
            }

            unset($data['laboratory_code']);
            $data['laboratory_id'] = $lab->id;

            if (isset($data['category'])) {
                // La catégorie doit exister : on n'en crée pas à partir d'une faute de frappe.
                $data['category_id'] = Category::where('name', $data['category'])
                    ->where('type', $this->type === 'equipment' ? 'equipment' : 'consumable')
                    ->where('is_active', true)
                    ->value('id');

                if (! $data['category_id']) {
                    $this->errors[] = ['line' => $line, 'messages' => ['Catégorie inconnue ou désactivée : '.$data['category'].'.']];

                    continue;
                }
            }

            unset($data['category']);

            $this->type === 'equipment' ? $this->equipment($data, $line) : $this->consumable($data, $line);
        }
    }

    /** @return array<int, array<string, mixed>> numéro de ligne => valeurs par titre de colonne */
    private function read(UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if (strtolower($file->getClientOriginalExtension()) === 'xlsx') {
            $reader = new XLSX\Reader(new XLSX\Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        } else {
            // Excel en français sépare souvent les CSV par des points-virgules.
            $first = (string) fgets(fopen($path, 'r'));
            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $reader = new CSV\Reader(new CSV\Options(SHOULD_PRESERVE_EMPTY_ROWS: true, FIELD_DELIMITER: $delimiter));
        }

        $reader->open($path);
        $rows = [];
        $header = null;
        $line = 0;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $line++;
                $cells = $row->toArray();

                if ($header === null) {
                    $header = array_map(fn ($title) => mb_strtolower(trim((string) $title)), $cells);

                    continue;
                }

                $values = [];

                foreach ($header as $position => $title) {
                    $values[$title] = $cells[$position] ?? null;
                }

                $rows[$line] = $values;
            }

            break; // première feuille seulement
        }

        $reader->close();

        return $rows;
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
