<?php

namespace App\Services\Inventory;

/**
 * One problem found in an imported file, located the way Excel shows it.
 */
final readonly class ImportError
{
    public function __construct(
        public int $line,
        public ?string $column,
        public string $message,
    ) {}

    /**
     * @return array{line: int, column: ?string, message: string}
     */
    public function toArray(): array
    {
        return ['line' => $this->line, 'column' => $this->column, 'message' => $this->message];
    }
}
