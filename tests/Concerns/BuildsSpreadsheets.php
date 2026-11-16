<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Real .xlsx files for import tests, so the reader is exercised as in production.
 */
trait BuildsSpreadsheets
{
    /**
     * @param  list<list<mixed>>  $rows  first row = headers
     */
    protected function spreadsheet(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $path;
    }

    /**
     * @param  list<list<mixed>>  $rows  first row = headers
     */
    protected function uploadedSpreadsheet(array $rows, string $name = 'inventaire.xlsx'): UploadedFile
    {
        return new UploadedFile($this->spreadsheet($rows), $name, test: true);
    }
}
