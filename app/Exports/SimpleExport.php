<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SimpleExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function __construct(private array $headings, private array $rows) {}

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        // Neutralise les textes qu'Excel exécuterait comme des formules.
        return array_map(fn ($row) => array_map(
            fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v,
            $row
        ), $this->rows);
    }
}
