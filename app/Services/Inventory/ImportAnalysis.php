<?php

namespace App\Services\Inventory;

/**
 * The outcome of reading an import file: the rows ready to save, or the reasons it cannot be imported.
 */
final readonly class ImportAnalysis
{
    /**
     * @param  array<int, array<string, mixed>>  $rows  validated values, keyed by Excel line number
     * @param  list<ImportError>  $errors
     */
    public function __construct(
        public array $rows,
        public array $errors,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
