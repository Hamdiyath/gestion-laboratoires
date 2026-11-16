<?php

namespace Tests\Unit\Enums;

use App\Enums\IncidentStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IncidentStatusTest extends TestCase
{
    /**
     * @return array<string, array{IncidentStatus, IncidentStatus, bool}>
     */
    public static function transitions(): array
    {
        $allowed = [
            'open → in progress' => [IncidentStatus::Open, IncidentStatus::InProgress],
            'open → resolved' => [IncidentStatus::Open, IncidentStatus::Resolved],
            'in progress → resolved' => [IncidentStatus::InProgress, IncidentStatus::Resolved],
            'resolved → closed' => [IncidentStatus::Resolved, IncidentStatus::Closed],
            'resolved → in progress (closure refused)' => [IncidentStatus::Resolved, IncidentStatus::InProgress],
        ];

        $cases = [];

        foreach (IncidentStatus::cases() as $from) {
            foreach (IncidentStatus::cases() as $to) {
                $isAllowed = in_array([$from, $to], $allowed, true);
                $cases["{$from->value} → {$to->value}"] = [$from, $to, $isAllowed];
            }
        }

        return $cases;
    }

    #[DataProvider('transitions')]
    public function test_allows_only_the_documented_transitions(IncidentStatus $from, IncidentStatus $to, bool $expected): void
    {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }

    public function test_only_open_and_in_progress_incidents_are_active(): void
    {
        $this->assertSame([IncidentStatus::Open, IncidentStatus::InProgress], IncidentStatus::active());
    }
}
