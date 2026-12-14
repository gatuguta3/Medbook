<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueApiTest extends TestCase
{
    use RefreshDatabase;

    private const AT = '2026-09-09T11:15:00+03:00';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(self::AT);
    }

    private function queue(): array
    {
        return $this->getJson('/api/queue?at='.urlencode(self::AT))->assertOk()->json('queue');
    }

    private function add(string $name, ?string $arrivedAt = null): int
    {
        return $this->postJson('/api/customers', [
            'name' => $name, 'service' => 'General', 'priority' => 'Normal', 'arrived_at' => $arrivedAt,
        ])->assertCreated()->json('id');
    }

    private function move(int $id, string $status)
    {
        return $this->patchJson("/api/customers/{$id}/status", ['status' => $status]);
    }

    public function test_supplied_scenario(): void
    {
        $this->seed();
        $queue = $this->queue();

        $this->assertSame(['Peter', 'Susan', 'Mary', 'John', 'Daniel'], array_column($queue, 'name'));
        $this->assertSame(
            ['Emergency', 'Emergency', 'Emergency', 'Emergency', 'Normal'],
            array_column($queue, 'effective_priority')
        );
    }

    public function test_reading_the_queue_repeatedly_never_stacks_escalation(): void
    {
        $this->add('Ann', '2026-09-09T10:14:00+03:00'); // 61 minutes

        $this->queue();
        $customer = $this->queue()[0];

        $this->assertSame('Priority', $customer['effective_priority']);
        $this->assertSame('Normal', $customer['original_priority']);
    }

    public function test_identical_arrival_times_keep_creation_order(): void
    {
        $this->add('First', self::AT);
        $this->add('Second', self::AT);

        $this->assertSame(['First', 'Second'], array_column($this->queue(), 'name'));
    }

    public function test_only_waiting_customers_are_queued(): void
    {
        $gone = $this->add('Gone');
        $this->add('Here');
        $this->move($gone, 'cancelled')->assertOk();

        $this->assertSame(['Here'], array_column($this->queue(), 'name'));
    }

    public function test_only_one_customer_can_be_served(): void
    {
        $first = $this->add('First');
        $second = $this->add('Second');

        $this->move($first, 'being_served')->assertOk();
        $this->move($second, 'being_served')->assertStatus(409);

        $this->assertSame(1, Customer::where('status', 'being_served')->count());
        $this->assertSame('waiting', Customer::find($second)->status->value);
    }

    public function test_invalid_transitions_are_rejected_and_change_nothing(): void
    {
        $id = $this->add('Ann');

        $this->move($id, 'completed')->assertStatus(409)
            ->assertJsonPath('message', 'Ann cannot go from Waiting to Completed.');
        $this->assertSame('waiting', Customer::find($id)->status->value);

        $this->move($id, 'cancelled')->assertOk();
        $this->move($id, 'waiting')->assertStatus(409);
    }

    public function test_returning_to_the_queue_does_not_reset_the_clock(): void
    {
        $id = $this->add('Ann', '2026-09-09T10:00:00+03:00');
        $this->move($id, 'being_served')->assertOk();
        $this->move($id, 'waiting')->assertOk();

        $this->assertSame(75, $this->queue()[0]['waiting_minutes']);
    }

    public function test_bad_input_gets_a_clear_error(): void
    {
        $this->postJson('/api/customers', [
            'name' => '', 'service' => 'General', 'priority' => 'VIP', 'arrived_at' => '2030-01-01T00:00:00Z',
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'priority', 'arrived_at']);

        $this->move(999, 'cancelled')->assertNotFound()->assertJsonPath('message', 'Customer not found.');
    }
}
