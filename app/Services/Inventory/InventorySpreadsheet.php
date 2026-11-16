<?php

namespace App\Services\Inventory;

use App\Enums\InventoryKind;
use App\Models\Consumable;
use App\Models\Equipment;
use DateTimeInterface;
use Generator;
use Illuminate\Database\Eloquent\Model;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options as ReaderOptions;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Reads and writes the inventory Excel files. Files are streamed, so large inventories
 * do not have to fit in memory.
 */
class InventorySpreadsheet
{
    /**
     * An empty file with the expected headers and one example line.
     */
    public function template(InventoryKind $kind): string
    {
        return $this->write(array_values($kind->columns()), [$kind->exampleRow()]);
    }

    /**
     * The given inventory, with the import columns first so the file can be imported back.
     *
     * @param  iterable<Equipment|Consumable>  $items  with their laboratory loaded
     */
    public function export(InventoryKind $kind, iterable $items): string
    {
        $headers = [...array_values($kind->columns()), 'Laboratoire'];

        if ($kind === InventoryKind::Equipment) {
            $headers[] = 'État';
        }

        $rows = (function () use ($kind, $items): Generator {
            foreach ($items as $item) {
                yield $this->exportRow($kind, $item);
            }
        })();

        return $this->write($headers, $rows);
    }

    /**
     * The cells of the first sheet, line by line. Empty lines are kept so line numbers match Excel.
     *
     * @return Generator<int, list<mixed>> line number => cell values
     */
    public function rows(string $path): Generator
    {
        $reader = new Reader(new ReaderOptions(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $line = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    yield ++$line => $row->toArray();
                }

                break;
            }
        } finally {
            $reader->close();
        }
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<list<mixed>>  $rows
     * @return string path of a temporary file, to delete after use
     */
    private function write(array $headers, iterable $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'inventaire').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValuesWithStyle($headers, new Style(fontBold: true)));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $path;
    }

    /**
     * @return list<mixed>
     */
    private function exportRow(InventoryKind $kind, Model $item): array
    {
        $cells = [];

        foreach (array_keys($kind->columns()) as $attribute) {
            $value = $item->getAttribute($attribute);

            $cells[] = match (true) {
                $value instanceof DateTimeInterface => $value->format('d/m/Y'),
                in_array($attribute, ['quantity', 'alert_threshold'], true) && $value !== null => (float) $value,
                default => $value,
            };
        }

        $cells[] = $item->laboratory->code;

        if ($item instanceof Equipment) {
            $cells[] = $item->status->label();
        }

        return $cells;
    }
}
