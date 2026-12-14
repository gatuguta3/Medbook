<?php

namespace App\Enums;

enum Status: string
{
    case Waiting = 'waiting';
    case BeingServed = 'being_served';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** The only permitted transitions (Rule 5). */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Waiting => [self::BeingServed, self::Cancelled],
            self::BeingServed => [self::Completed, self::Waiting],
            self::Completed, self::Cancelled => [],
        };
    }

    public function label(): string
    {
        return $this === self::BeingServed ? 'Being Served' : $this->name;
    }
}
