<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class QueueController extends Controller
{
    // Status constants
    const STATUS_WAITING = 'waiting';
    const STATUS_BEING_SERVED = 'being_served';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Priority constants
    const PRIORITY_NORMAL = 'normal';
    const PRIORITY_PRIORITY = 'priority';
    const PRIORITY_EMERGENCY = 'emergency';

    /**
     * Display the current queue
     * GET /api/queue
     */
    public function index()
    {
        // Don't use cache for queue data - always query fresh
        $this->refreshQueuePriorities();

        // Get waiting customers - force fresh query
        $queue = Customer::where('status', self::STATUS_WAITING)
            ->orderByRaw("FIELD(effective_priority, 'emergency', 'priority', 'normal')")
            ->orderBy('arrival_time', 'asc')
            ->get();

        // Get currently serving customer
        $serving = Customer::where('status', self::STATUS_BEING_SERVED)
            ->first();

        // Safe count
        $totalWaiting = $queue ? $queue->count() : 0;

        // Safe first item
        $nextCustomer = ($queue && $queue->isNotEmpty()) ? $queue->first() : null;

        return response()->json([
            'success' => true,
            'data' => [
                'queue' => $queue,
                'currently_serving' => $serving,
                'total_waiting' => $totalWaiting,
                'next_customer' => $nextCustomer
            ]
        ], 200);
    }

    /**
     * Add a new customer to the queue
     * POST /api/queue
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'priority' => 'required|in:normal,priority,emergency',
            'arrival_time' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Set arrival time if not provided
        $arrivalTime = $request->arrival_time ?? now();

        // Create customer with waiting status
        $customer = Customer::create([
            'name' => $request->name,
            'arrival_time' => $arrivalTime,
            'original_priority' => $request->priority,
            'effective_priority' => $request->priority,
            'status' => self::STATUS_WAITING
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Customer added to queue successfully',
            'data' => $customer
        ], 201);
    }

    /**
     * Serve the next customer in queue
     * POST /api/queue/serve-next
     */
    public function serveNext(Request $request)
    {
        // Check if someone is already being served
        $currentServing = Customer::where('status', self::STATUS_BEING_SERVED)->first();
        
        if ($currentServing) {
            return response()->json([
                'success' => false,
                'message' => 'Customer ' . $currentServing->name . ' is currently being served',
                'data' => $currentServing
            ], 422);
        }

        // Refresh queue to apply priority rules
        $this->refreshQueuePriorities();

        // Get next customer based on priority rules
        $nextCustomer = $this->getNextCustomer();

        if (!$nextCustomer) {
            return response()->json([
                'success' => false,
                'message' => 'No customers in queue'
            ], 404);
        }

        // Update customer status to being served
        $nextCustomer->update([
            'status' => self::STATUS_BEING_SERVED,
            'updated_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Now serving: ' . $nextCustomer->name,
            'data' => $nextCustomer
        ], 200);
    }

    /**
     * Complete the current service
     * POST /api/queue/complete-current
     */
    public function completeCurrent(Request $request)
    {
        $currentServing = Customer::where('status', self::STATUS_BEING_SERVED)->first();

        if (!$currentServing) {
            return response()->json([
                'success' => false,
                'message' => 'No customer is currently being served'
            ], 404);
        }

        $currentServing->update([
            'status' => self::STATUS_COMPLETED,
            'updated_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Service completed for: ' . $currentServing->name
        ], 200);
    }

    /**
     * Get queue statistics
     * GET /api/queue/stats
     */
    public function getStats()
    {
        $this->refreshQueuePriorities();

        $stats = [
            'total_waiting' => Customer::where('status', self::STATUS_WAITING)->count(),
            'currently_serving' => Customer::where('status', self::STATUS_BEING_SERVED)->count(),
            'completed_today' => Customer::where('status', self::STATUS_COMPLETED)
                ->whereDate('updated_at', today())
                ->count(),
            'priority_distribution' => [
                'emergency' => Customer::where('status', self::STATUS_WAITING)
                    ->where('effective_priority', self::PRIORITY_EMERGENCY)->count(),
                'priority' => Customer::where('status', self::STATUS_WAITING)
                    ->where('effective_priority', self::PRIORITY_PRIORITY)->count(),
                'normal' => Customer::where('status', self::STATUS_WAITING)
                    ->where('effective_priority', self::PRIORITY_NORMAL)->count(),
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ], 200);
    }

    /**
     * Manually refresh the queue
     * POST /api/queue/refresh
     */
    public function refreshQueue()
    {
        $this->refreshQueuePriorities();

        return response()->json([
            'success' => true,
            'message' => 'Queue refreshed successfully',
            'timestamp' => now()->toDateTimeString()
        ], 200);
    }

    /**
     * Get the next customer to be served
     */
    private function getNextCustomer()
    {
        return Customer::where('status', self::STATUS_WAITING)
            ->orderByRaw("FIELD(effective_priority, 'emergency', 'priority', 'normal')")
            ->orderBy('arrival_time', 'asc')
            ->first();
    }

    /**
     * Refresh queue priorities
     */
    private function refreshQueuePriorities()
    {
        try {
            $waitingCustomers = Customer::where('status', self::STATUS_WAITING)->get();

            foreach ($waitingCustomers as $customer) {
                $newPriority = $this->calculateEffectivePriority($customer);
                
                if ($newPriority !== $customer->effective_priority) {
                    $customer->update([
                        'effective_priority' => $newPriority
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Log error but don't crash
            \Log::error('Queue refresh error: ' . $e->getMessage());
        }
    }

    /**
     * Calculate effective priority based on waiting time
     */
    private function calculateEffectivePriority(Customer $customer)
    {
        try {
            $waitingMinutes = Carbon::parse($customer->arrival_time)->diffInMinutes(now());
            $originalPriority = $customer->original_priority;

            // Rules for priority escalation
            if ($originalPriority === self::PRIORITY_NORMAL) {
                if ($waitingMinutes > 60 && $waitingMinutes <= 90) {
                    return self::PRIORITY_PRIORITY;
                } elseif ($waitingMinutes > 90) {
                    return self::PRIORITY_EMERGENCY;
                }
            } elseif ($originalPriority === self::PRIORITY_PRIORITY) {
                if ($waitingMinutes > 45) {
                    return self::PRIORITY_EMERGENCY;
                }
            }

            return $originalPriority;
        } catch (\Exception $e) {
            return $customer->original_priority;
        }
    }

    /**
     * Display specific customer
     * GET /api/queue/{id}
     */
    public function show($id)
    {
        $customer = Customer::find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $customer
        ], 200);
    }

    /**
     * Update customer
     * PUT/PATCH /api/queue/{id}
     */
    public function update(Request $request, $id)
    {
        $customer = Customer::find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'priority' => 'sometimes|in:normal,priority,emergency',
            'status' => 'sometimes|in:waiting,being_served,completed,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->has('priority')) {
            $customer->original_priority = $request->priority;
            $customer->effective_priority = $request->priority;
        }

        if ($request->has('status')) {
            $customer->status = $request->status;
        }

        $customer->save();

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => $customer
        ], 200);
    }

    /**
     * Delete customer
     * DELETE /api/queue/{id}
     */
    public function destroy($id)
    {
        $customer = Customer::find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        $customer->update(['status' => self::STATUS_CANCELLED]);

        return response()->json([
            'success' => true,
            'message' => 'Customer removed from queue'
        ], 200);
    }
}