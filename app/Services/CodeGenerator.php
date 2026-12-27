<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * CDC fonctionnel §4.1: PREFIX-YEAR-0001 codes, never reused.
 */
class CodeGenerator
{
    public const EQUIPMENT = 'MAT';

    public const CONSUMABLE = 'CON';

    public const SESSION = 'TP';

    public const INCIDENT = 'INC';

    /**
     * @param  callable(string): bool|null  $taken  Tells whether somebody already typed that code by hand.
     */
    public function next(string $prefix, ?callable $taken = null): string
    {
        return DB::transaction(function () use ($prefix, $taken): string {
            $key = ['prefix' => $prefix, 'year' => now()->year];
            DB::table('code_sequences')->insertOrIgnore([...$key, 'last_number' => 0]);
            $number = (int) DB::table('code_sequences')->where($key)->lockForUpdate()->value('last_number');

            do {
                $code = sprintf('%s-%d-%04d', $prefix, $key['year'], ++$number);
            } while ($taken !== null && $taken($code));

            DB::table('code_sequences')->where($key)->update(['last_number' => $number]);

            return $code;
        });
    }
}
