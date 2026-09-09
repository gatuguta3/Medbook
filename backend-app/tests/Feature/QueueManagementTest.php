<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class QueueManagementTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_serves_next_customer()
    {
        $customer1 = Customer::factory()->create([
            'status' => 0,
            'effective_priority' => 1,
            'arrival_time' => now()->subMinutes(10),
        ]);

        $customer2 = Customer::factory()->create([
            'status' => 0,
            'effective_priority' => 2,
            'arrival_time' => now()->subMinutes(5),
        ]);

        $response = $this->postJson('/api/queue/serve-next');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => "Now serving: {$customer2->name}",
            ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer2->id,
            'status' => 1, // being_served
        ]);
    }

    /** @test */
    public function it_completes_current_service()
    {
        $customer = Customer::factory()->create([
            'status' => 1, // being_served
            'service_started_at' => now()->subMinutes(5),
        ]);

        $response = $this->postJson('/api/queue/complete-current');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => "Service completed for: {$customer->name}",
            ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'status' => 2, // completed
        ]);
    }

    /** @test */
    public function it_returns_customer_to_queue()
    {
        $customer = Customer::factory()->create([
            'status' => 1, // being_served
            'service_started_at' => now(),
        ]);

        $response = $this->patchJson("/api/queue/{$customer->id}", [
            'status' => 0, // waiting
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'status' => 0, // waiting
            'service_started_at' => null,
        ]);
    }

    /** @test */
    public function it_cancels_customer()
    {
        $customer = Customer::factory()->create([
            'status' => 0, // waiting
        ]);

        $response = $this->deleteJson("/api/queue/{$customer->id}");

        $response->assertStatus(200);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'status' => 3, // cancelled
        ]);
    }
}