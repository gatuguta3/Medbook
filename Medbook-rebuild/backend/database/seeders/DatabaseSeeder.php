<?php

namespace Database\Seeders;

use App\Enums\Priority;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/** The scenario from the brief. Only inputs are stored; nothing about the result. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $scenario = [
            ['Peter', '09:45', Priority::Normal],
            ['Mary', '11:01', Priority::Emergency],
            ['John', '11:04', Priority::Emergency],
            ['Susan', '10:25', Priority::Priority],
            ['Daniel', '10:50', Priority::Normal],
        ];

        foreach ($scenario as [$name, $time, $priority]) {
            Customer::create([
                'name' => $name,
                'service' => 'General enquiry',
                'arrived_at' => CarbonImmutable::parse("2026-09-09 {$time}", 'Africa/Nairobi')->utc(),
                'original_priority' => $priority,
            ]);
        }
    }
}
