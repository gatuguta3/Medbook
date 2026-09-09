<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition()
    {
        return [
            'name' => $this->faker->name(),
            'service_type' => $this->faker->randomElement(['general', 'consultation', 'follow_up', 'prescription', 'lab_test']),
            'arrival_time' => now()->subMinutes($this->faker->numberBetween(1, 120)),
            'original_priority' => $this->faker->numberBetween(1, 3),
            'effective_priority' => $this->faker->numberBetween(1, 3),
            'status' => 0, // waiting
            'service_started_at' => null,
            'service_completed_at' => null,
        ];
    }

    // State helpers
    public function waiting()
    {
        return $this->state(fn (array $attributes) => [
            'status' => 0,
        ]);
    }

    public function beingServed()
    {
        return $this->state(fn (array $attributes) => [
            'status' => 1,
            'service_started_at' => now(),
        ]);
    }

    public function completed()
    {
        return $this->state(fn (array $attributes) => [
            'status' => 2,
            'service_completed_at' => now(),
        ]);
    }

    public function emergency()
    {
        return $this->state(fn (array $attributes) => [
            'original_priority' => 3,
            'effective_priority' => 3,
        ]);
    }
}