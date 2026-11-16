<?php

namespace App\Services\Inventory;

use App\Enums\InventoryKind;
use App\Models\Laboratory;
use DateTimeInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use OpenSpout\Common\Exception\OpenSpoutException;

/**
 * Provisional: the import logic of M4 belongs to member 2. The screens only rely on
 * analyse() and commit(), so the implementation can be swapped without touching them.
 *
 * A file is imported entirely or not at all: one invalid line blocks the whole file,
 * so a corrected file can be sent again without creating duplicates.
 */
class InventoryImport
{
    public const MAX_ROWS = 2000;

    public function __construct(private InventorySpreadsheet $spreadsheet) {}

    public function analyse(string $path, InventoryKind $kind): ImportAnalysis
    {
        try {
            return $this->analyseRows($this->spreadsheet->rows($path), $kind);
        } catch (OpenSpoutException) {
            return new ImportAnalysis([], [new ImportError(1, null, 'Le fichier n\'est pas un classeur Excel (.xlsx) lisible.')]);
        }
    }

    /**
     * @return int number of items created
     */
    public function commit(ImportAnalysis $analysis, InventoryKind $kind, Laboratory $laboratory): int
    {
        $model = $kind->model();

        return DB::transaction(function () use ($analysis, $model, $laboratory): int {
            foreach ($analysis->rows as $attributes) {
                $model::create([...$attributes, 'laboratory_id' => $laboratory->id]);
            }

            return count($analysis->rows);
        });
    }

    /**
     * @param  iterable<int, list<mixed>>  $lines
     */
    private function analyseRows(iterable $lines, InventoryKind $kind): ImportAnalysis
    {
        $columns = $kind->columns();
        // One message per cell is enough to correct a file: stop at the first failing rule.
        $rules = array_map(fn (array $fieldRules) => ['bail', ...$fieldRules], $kind->rowRules());
        $positions = null;
        $rows = [];
        $errors = [];
        $seenUniqueValues = [];
        $uniqueColumn = $kind->uniqueColumn();
        $dataLines = 0;

        foreach ($lines as $line => $cells) {
            if ($positions === null) {
                $positions = $this->columnPositions($cells, $columns);
                $missing = array_diff_key(array_filter($rules, fn (array $fieldRules) => in_array('required', $fieldRules, true)), $positions);

                foreach (array_keys($missing) as $attribute) {
                    $errors[] = new ImportError($line, $columns[$attribute], "La colonne « {$columns[$attribute]} » est absente de la première ligne.");
                }

                if ($errors !== []) {
                    return new ImportAnalysis([], $errors);
                }

                continue;
            }

            $values = $this->lineValues($cells, $positions, $rules);

            if (array_filter($values, fn (mixed $value) => $value !== null) === []) {
                continue;
            }

            if (++$dataLines > self::MAX_ROWS) {
                return new ImportAnalysis([], [new ImportError($line, null, 'Le fichier dépasse '.self::MAX_ROWS.' lignes : découpez-le en plusieurs fichiers.')]);
            }

            $validator = Validator::make($values, $rules, [], $columns);
            $lineErrors = [];

            foreach ($validator->errors()->messages() as $attribute => $messages) {
                foreach ($messages as $message) {
                    $lineErrors[] = new ImportError($line, $columns[$attribute] ?? null, $message);
                }
            }

            if ($uniqueColumn !== null && is_string($values[$uniqueColumn] ?? null)) {
                $key = Str::lower($values[$uniqueColumn]);

                if (isset($seenUniqueValues[$key])) {
                    $lineErrors[] = new ImportError($line, $columns[$uniqueColumn], "Valeur déjà présente à la ligne {$seenUniqueValues[$key]} du fichier.");
                } else {
                    $seenUniqueValues[$key] = $line;
                }
            }

            if ($lineErrors === []) {
                $rows[$line] = Arr::only($validator->validated(), array_keys($columns));
            } else {
                array_push($errors, ...$lineErrors);
            }
        }

        if ($positions === null || ($rows === [] && $errors === [])) {
            return new ImportAnalysis([], [new ImportError(1, null, 'Le fichier ne contient aucune ligne à importer.')]);
        }

        return $errors === [] ? new ImportAnalysis($rows, []) : new ImportAnalysis([], $errors);
    }

    /**
     * Headers are matched without case, accents or punctuation, and in any order; unknown columns
     * (such as "Laboratoire" in an exported file) are ignored.
     *
     * @param  list<mixed>  $headerCells
     * @param  array<string, string>  $columns
     * @return array<string, int> attribute => cell position
     */
    private function columnPositions(array $headerCells, array $columns): array
    {
        $expected = array_flip(array_map(fn (string $label) => Str::slug($label), $columns));
        $positions = [];

        foreach ($headerCells as $position => $header) {
            $attribute = $expected[Str::slug((string) $header)] ?? null;

            if ($attribute !== null && ! isset($positions[$attribute])) {
                $positions[$attribute] = $position;
            }
        }

        return $positions;
    }

    /**
     * @param  list<mixed>  $cells
     * @param  array<string, int>  $positions
     * @param  array<string, array<mixed>>  $rules
     * @return array<string, mixed>
     */
    private function lineValues(array $cells, array $positions, array $rules): array
    {
        $values = [];

        foreach ($positions as $attribute => $position) {
            $values[$attribute] = $this->normalise($cells[$position] ?? null, $rules[$attribute]);
        }

        return $values;
    }

    /**
     * Turns what Excel stores into what the validation rules expect: a code typed as a number
     * becomes text, "15/09/2022" or a date cell becomes 2022-09-15, "12,5" becomes 12.5.
     *
     * @param  array<mixed>  $fieldRules
     */
    private function normalise(mixed $value, array $fieldRules): mixed
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === null || $value === '') {
            return null;
        }

        if (in_array('date', $fieldRules, true)) {
            if ($value instanceof DateTimeInterface) {
                return $value->format('Y-m-d');
            }

            if (is_string($value) && preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $value, $parts)) {
                return sprintf('%04d-%02d-%02d', $parts[3], $parts[2], $parts[1]);
            }

            // A date in a cell without date format arrives as Excel's serial number (days since 1899-12-30).
            if ((is_int($value) || is_float($value)) && $value >= 1 && $value < 2958466) {
                return Carbon::create(1899, 12, 30)->addDays((int) floor($value))->format('Y-m-d');
            }

            return $value;
        }

        if (in_array('numeric', $fieldRules, true) || in_array('integer', $fieldRules, true)) {
            if (is_string($value) && preg_match('/^-?\d+,\d+$/', $value)) {
                return str_replace(',', '.', $value);
            }

            return is_float($value) && floor($value) === $value ? (int) $value : $value;
        }

        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }

        return is_scalar($value) ? (string) $value : $value;
    }
}
