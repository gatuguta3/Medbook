<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CustomerModelTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_creates_customer_with_default_values()
    {
        $customer = Customer::factory()->create();

        $this->assertEquals(0, $customer->status); // waiting
        $this->assertEquals(1, $customer->original_priority);
        $this->assertEquals(1, $customer->effective_priority);
    }

    /** @test */
    public function it_casts_dates_properly()
    {
        $customer = Customer::factory()->create([
            'arrival_time' => '2026-09-08 10:00:00',
            'service_started_at' => '2026-09-08 10:30:00',
        ]);

        $this->assertInstanceOf(\Carbon\Carbon::class, $customer->arrival_time);
        $this->assertInstanceOf(\Carbon\Carbon::class, $customer->service_started_at);
    }

    /** @test */
    public function it_checks_status_helpers()
    {
        $waitingCustomer = Customer::factory()->create(['status' => 0]);
        $servingCustomer = Customer::factory()->create(['status' => 1]);
        $completedCustomer = Customer::factory()->create(['status' => 2]);

        $this->assertTrue($waitingCustomer->isWaiting());
        $this->assertTrue($servingCustomer->isBeingServed());
        $this->assertTrue($completedCustomer->isCompleted());
    }
}