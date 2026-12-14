<?php

namespace App\Services;

use App\Enums\Priority;
use App\Models\Customer;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Pure queue rules: no database and no system clock.
 * The point in time is always passed in, so results are repeatable.
 */
class QueueCalculator
{
    public function waitingMinutes(CarbonInterface $arrivedAt, CarbonInterface $at): int
    {
        // Whole minutes completed; never negative.
        return max(0, intdiv($at->getTimestamp() - $arrivedAt->getTimestamp(), 60));
    }

    /** Always worked out from the ORIGINAL priority, and never saved. */
    public function effectivePriority(Priority $original, int $minutes): Priority
    {
        return match ($original) {
            Priority::Normal => match (true) {
                $minutes >= 90 => Priority::Emergency,
                $minutes >= 60 => Priority::Priority,
                default => Priority::Normal,
            },
            Priority::Priority => $minutes >= 45 ? Priority::Emergency : Priority::Priority,
            Priority::Emergency => Priority::Emergency,
        };
    }

    /**
     * Effective priority (highest first), then arrival time, then creation order (id).
     *
     * @param  Collection<int, Customer>  $waiting
     * @return Collection<int, array{customer: Customer, minutes: int, effective: Priority}>
     */
    public function order(Collection $waiting, CarbonInterface $at): Collection
    {
        return $waiting
            ->map(function (Customer $customer) use ($at) {
                $minutes = $this->waitingMinutes($customer->arrived_at, $at);

                return [
                    'customer' => $customer,
                    'minutes' => $minutes,
                    'effective' => $this->effectivePriority($customer->original_priority, $minutes),
                ];
            })
            ->sort(fn (array $a, array $b) => ($b['effective']->value <=> $a['effective']->value)
                ?: ($a['customer']->arrived_at->getTimestamp() <=> $b['customer']->arrived_at->getTimestamp())
                ?: ($a['customer']->id <=> $b['customer']->id))
            ->values();
    }
}
