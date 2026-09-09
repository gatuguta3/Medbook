<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Customer;
use App\Http\Controllers\QueueController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class QueueControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $queueController;

    protected function setUp(): void
    {
        parent::setUp();
        $this->queueController = new QueueController();
    }

    /** @test */
    public function it_orders_queue_by_priority_and_arrival_time()
    {
        // Create customers with different priorities and arrival times
        $normalCustomer = Customer::factory()->create([
            'effective_priority' => 1,
            'arrival_time' => now()->subMinutes(10),
            'status' => 0,
        ]);

        $emergencyCustomer = Customer::factory()->create([
            'effective_priority' => 3,
            'arrival_time' => now()->subMinutes(5),
            'status' => 0,
        ]);

        $priorityCustomer = Customer::factory()->create([
            'effective_priority' => 2,
            'arrival_time' => now()->subMinutes(15),
            'status' => 0,
        ]);

        $response = $this->getJson('/api/queue');
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'queue',
                    'currently_serving',
                    'total_waiting',
                    'next_customer'
                ]
            ]);

        $queue = $response->json('data.queue');
        
        // Emergency should be first
        $this->assertEquals($emergencyCustomer->id, $queue[0]['id']);
        // Priority should be second
        $this->assertEquals($priorityCustomer->id, $queue[1]['id']);
        // Normal should be last
        $this->assertEquals($normalCustomer->id, $queue[2]['id']);
    }

    /** @test */
    public function it_calculates_waiting_time_correctly()
    {
        $customer = Customer::factory()->create([
            'arrival_time' => now()->subMinutes(30),
            'status' => 0,
        ]);

        $response = $this->getJson('/api/queue');
        
        $queue = $response->json('data.queue');
        $firstCustomer = $queue[0];
        
        $this->assertArrayHasKey('waiting_time', $firstCustomer);
        $this->assertEquals(30, $firstCustomer['waiting_time']['minutes']);
        $this->assertEquals('30 min', $firstCustomer['waiting_time']['human_readable']);
    }

    /** @test */
    public function it_escalates_priority_based_on_waiting_time()
    {
        // Create a normal priority customer who has waited 61 minutes
        $customer = Customer::factory()->create([
            'original_priority' => 1,
            'effective_priority' => 1,
            'arrival_time' => now()->subMinutes(61),
            'status' => 0,
        ]);

        // Trigger queue refresh
        $this->postJson('/api/queue/refresh');

        $customer->refresh();
        
        // Should escalate to priority (2)
        $this->assertEquals(2, $customer->effective_priority);
    }

    /** @test */
    public function it_prevents_serving_when_someone_is_being_served()
    {
        $currentServing = Customer::factory()->create([
            'status' => 1, // being_served
        ]);

        $waitingCustomer = Customer::factory()->create([
            'status' => 0, // waiting
        ]);

        $response = $this->postJson('/api/queue/serve-next');

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => "Customer {$currentServing->name} is currently being served"
            ]);
    }
}