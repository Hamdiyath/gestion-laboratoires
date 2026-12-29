<?php

namespace App\Exports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Feuille Excel simple : une ligne de titres puis les données. */
class SimpleExport
{
    public function __construct(private array $headings, private array $rows) {}

    public function download(string $filename): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer = new Writer;
        $writer->openToFile($path);

        foreach ([$this->headings, ...$this->rows] as $row) {
            // detectFormulas: false : un texte commençant par « = » reste un texte.
            $writer->addRow(Row::fromValues(array_values($row), detectFormulas: false));
        }

        $writer->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
