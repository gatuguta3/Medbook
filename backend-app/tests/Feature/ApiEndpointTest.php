<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ApiEndpointTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_returns_queue_index()
    {
        Customer::factory()->count(5)->create(['status' => 0]);

        $response = $this->getJson('/api/queue');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'queue' => [
                        '*' => [
                            'id',
                            'name',
                            'service_type',
                            'arrival_time',
                            'original_priority',
                            'effective_priority',
                            'status',
                            'waiting_time'
                        ]
                    ],
                    'currently_serving',
                    'total_waiting',
                    'next_customer'
                ]
            ]);
    }

    /** @test */
    public function it_returns_all_customers()
    {
        Customer::factory()->count(10)->create();

        $response = $this->getJson('/api/customers');

        $response->assertStatus(200)
            ->assertJsonCount(10, 'data');
    }

    /** @test */
    public function it_returns_queue_stats()
    {
        Customer::factory()->count(3)->create(['status' => 0, 'effective_priority' => 1]);
        Customer::factory()->count(2)->create(['status' => 0, 'effective_priority' => 2]);
        Customer::factory()->create(['status' => 1]); // being served

        $response = $this->getJson('/api/queue/stats');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_waiting' => 5,
                    'currently_serving' => 1,
                ]
            ]);
    }
}