<?php

namespace Tests\Unit;

use App\Enums\Priority;
use App\Services\QueueCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QueueCalculatorTest extends TestCase
{
    public static function thresholds(): array
    {
        return [
            'normal 59' => [Priority::Normal, 59, Priority::Normal],
            'normal 60' => [Priority::Normal, 60, Priority::Priority],
            'normal 89' => [Priority::Normal, 89, Priority::Priority],
            'normal 90' => [Priority::Normal, 90, Priority::Emergency],
            'priority 44' => [Priority::Priority, 44, Priority::Priority],
            'priority 45' => [Priority::Priority, 45, Priority::Emergency],
            'emergency 0' => [Priority::Emergency, 0, Priority::Emergency],
        ];
    }

    #[DataProvider('thresholds')]
    public function test_escalation_thresholds_are_inclusive(Priority $original, int $minutes, Priority $expected): void
    {
        $this->assertSame($expected, (new QueueCalculator)->effectivePriority($original, $minutes));
    }

    public function test_only_completed_minutes_count(): void
    {
        $arrived = CarbonImmutable::parse('2026-09-09 10:00:00');

        $this->assertSame(59, (new QueueCalculator)->waitingMinutes($arrived, $arrived->addSeconds(3599)));
    }
}
