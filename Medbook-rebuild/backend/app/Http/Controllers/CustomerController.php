<?php

namespace App\Http\Controllers;

use App\Enums\Priority;
use App\Enums\Status;
use App\Models\Customer;
use App\Services\QueueCalculator;
use App\Services\QueueService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(
        private QueueCalculator $calculator,
        private QueueService $queueService,
    ) {}

    /** GET /api/queue  (optional ?at=2026-09-09T11:15:00+03:00) */
    public function queue(Request $request)
    {
        $request->validate(['at' => ['nullable', 'date']]);
        $at = $request->filled('at') ? CarbonImmutable::parse($request->query('at')) : CarbonImmutable::now();

        $queue = $this->calculator
            ->order(Customer::where('status', Status::Waiting)->get(), $at)
            ->map(fn (array $row, int $index) => [
                ...$this->present($row['customer']),
                'position' => $index + 1,
                'waiting_minutes' => $row['minutes'],
                'effective_priority' => $row['effective']->name,
            ]);

        $serving = Customer::where('status', Status::BeingServed)->first();

        return response()->json([
            'assessed_at' => $at->toIso8601String(),
            'serving' => $serving ? $this->present($serving) : null,
            'next' => $queue->first(),
            'queue' => $queue,
        ]);
    }

    /** POST /api/customers */
    public function store(Request $request)
    {
        $priorities = array_column(Priority::cases(), 'name');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'service' => ['required', 'string', 'max:100'],
            'priority' => ['required', Rule::in($priorities)],
            'arrived_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        $customer = Customer::create([
            'name' => $data['name'],
            'service' => $data['service'],
            'original_priority' => constant(Priority::class.'::'.$data['priority']),
            // Converted to UTC so every stored time is comparable.
            'arrived_at' => CarbonImmutable::parse($data['arrived_at'] ?? 'now')->utc(),
        ]);

        return response()->json($this->present($customer), 201);
    }

    /** PATCH /api/customers/{customer}/status */
    public function updateStatus(Request $request, Customer $customer)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(Status::class)]]);

        return response()->json($this->present(
            $this->queueService->changeStatus($customer, Status::from($data['status']))
        ));
    }

    private function present(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'service' => $customer->service,
            'arrived_at' => $customer->arrived_at->toIso8601String(),
            'original_priority' => $customer->original_priority->name,
            'status' => $customer->status->value,
        ];
    }
}
