<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CustomerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function user_can_register_customer()
    {
        $response = $this->postJson('/api/customers', [
            'name' => 'John Doe',
            'service_type' => 'general',
            'arrival_time' => now()->toISOString(),
            'original_priority' => 1,
            'effective_priority' => 1,
            'status' => 0,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Customer created successfully',
                'data' => [
                    'name' => 'John Doe',
                    'service_type' => 'general',
                    'status' => 0,
                ]
            ]);

        $this->assertDatabaseHas('customers', [
            'name' => 'John Doe',
            'service_type' => 'general',
        ]);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $response = $this->postJson('/api/customers', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'arrival_time', 'original_priority']);
    }

    /** @test */
    public function it_rejects_invalid_priority_values()
    {
        $response = $this->postJson('/api/customers', [
            'name' => 'Invalid Priority',
            'service_type' => 'general',
            'arrival_time' => now()->toISOString(),
            'original_priority' => 99, // Invalid
            'effective_priority' => 99, // Invalid
            'status' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['original_priority', 'effective_priority']);
    }

    /** @test */
    public function it_rejects_invalid_status_values()
    {
        $response = $this->postJson('/api/customers', [
            'name' => 'Invalid Status',
            'service_type' => 'general',
            'arrival_time' => now()->toISOString(),
            'original_priority' => 1,
            'effective_priority' => 1,
            'status' => 99, // Invalid
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }
}