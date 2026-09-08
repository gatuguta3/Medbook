<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class QueueController extends Controller
{
   // Status constants (INTEGERS - matching priorities)
    const STATUS_WAITING = 0;
    const STATUS_BEING_SERVED = 1;
    const STATUS_COMPLETED = 2;
    const STATUS_CANCELLED = 3;

    // Priority constants (INTEGERS)
    const PRIORITY_NORMAL = 1;
    const PRIORITY_PRIORITY = 2;
    const PRIORITY_EMERGENCY = 3;

    /**
     * Display the current queue
     * GET /api/queue
     */
   public function index()
    {
        try {
            $this->autoRefreshQueue();

            $serving = Customer::where('status', self::STATUS_BEING_SERVED)
                ->first();
            
            if ($serving) {
                $serving = $this->formatCustomerWithWaitingTime($serving);
            }

            $queue = $this->getOrderedQueue();

            return response()->json([
                'success' => true,
                'data' => [
                    'queue' => $queue,
                    'currently_serving' => $serving,
                    'total_waiting' => $queue->count(),
                    'next_customer' => $queue->first(),
                    'last_refresh' => Cache::get('queue_last_refresh', 'Never'),
                    'next_refresh' => Cache::get('queue_next_refresh', now()->addSeconds(30)->toDateTimeString())
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('Queue index error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error loading queue'
            ], 500);
        }
    }

    /**
     * Get ordered queue with waiting time calculated
     */
      private function getOrderedQueue()
    {
        try {
            $customers = Customer::where('status', self::STATUS_WAITING)
                ->orderBy('effective_priority', 'desc')
                ->orderBy('arrival_time', 'asc')
                ->get();
            
            return $customers->map(function ($customer) {
                return $this->formatCustomerWithWaitingTime($customer);
            });
        } catch (\Exception $e) {
            Log::error('Error getting ordered queue: ' . $e->getMessage());
            return collect([]);
        }
    }
    /**
     * Format customer with waiting time
     */
      private function formatCustomerWithWaitingTime($customer)
    {
        $waitingTime = null;
        
        if ($customer->status === self::STATUS_WAITING) {
            $waitingTime = $this->calculateWaitingTime($customer);
        }
        
        $customerData = $customer->toArray();
        $customerData['waiting_time'] = $waitingTime;
        $customerData['status_label'] = $this->getStatusLabel($customer->status);
        
        return $customerData;
    }

    /**
     * Calculate waiting time for a customer
     */
    private function calculateWaitingTime($customer)
    {
        try {
            $arrivalTime = $this->safeParseDate($customer->arrival_time);
            
            if (!$arrivalTime) {
                return [
                    'minutes' => 0,
                    'human_readable' => 'Unknown',
                    'arrived_at' => null
                ];
            }

            $waitingMinutes = (int) floor($arrivalTime->diffInMinutes(now()));
            
            return [
                'minutes' => $waitingMinutes,
                'human_readable' => $this->formatWaitingTime($waitingMinutes),
                'arrived_at' => $arrivalTime->format('H:i:s'),
                'waiting_since' => $arrivalTime->diffForHumans(now())
            ];
        } catch (\Exception $e) {
            Log::error('Waiting time calculation error: ' . $e->getMessage());
            return [
                'minutes' => 0,
                'human_readable' => 'Unknown',
                'arrived_at' => null,
                'waiting_since' => null
            ];
        }
    }

    /**
     * Format waiting time in human-readable format
     */
    private function formatWaitingTime($minutes)
    {
        $minutes = (int) floor($minutes);
        
        if ($minutes < 1) {
            return 'Just arrived';
        }
        
        if ($minutes < 60) {
            return $minutes . ' min';
        }
        
        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;
        
        if ($remainingMinutes > 0) {
            return $hours . ' hr ' . $remainingMinutes . ' min';
        }
        
        return $hours . ' hr';
    }


     private function getStatusLabel($status)
    {
        $labels = [
            self::STATUS_WAITING => 'Waiting',
            self::STATUS_BEING_SERVED => 'Being Served',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
        
        return $labels[$status] ?? 'Unknown';
    }

    /**
     * Auto refresh queue every 30 seconds
     */
    private function autoRefreshQueue()
    {
        try {
            $lastRefresh = Cache::get('queue_last_refresh_time');
            
            if ($lastRefresh) {
                try {
                    if (is_string($lastRefresh)) {
                        $lastRefresh = Carbon::parse($lastRefresh);
                    } elseif (!$lastRefresh instanceof Carbon) {
                        $lastRefresh = null;
                    }
                } catch (\Exception $e) {
                    $lastRefresh = null;
                }
            }

            $refreshInterval = 30;
            $shouldRefresh = false;

            if (!$lastRefresh) {
                $shouldRefresh = true;
            } else {
                try {
                    $diffInSeconds = $lastRefresh->diffInSeconds(now());
                    if ($diffInSeconds >= $refreshInterval) {
                        $shouldRefresh = true;
                    }
                } catch (\Exception $e) {
                    $shouldRefresh = true;
                }
            }

            if ($shouldRefresh) {
                $this->refreshQueuePriorities();
                
                Cache::put('queue_last_refresh_time', now()->toDateTimeString(), 60);
                Cache::put('queue_last_refresh', now()->toDateTimeString(), 60);
                Cache::put('queue_next_refresh', now()->addSeconds($refreshInterval)->toDateTimeString(), 60);
                
                Log::info('Queue auto-refreshed', [
                    'timestamp' => now()->toDateTimeString()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Auto refresh error: ' . $e->getMessage());
        }
    }

    /**
     * Refresh queue priorities
     */
    private function refreshQueuePriorities()
    {
        try {
            $waitingCustomers = Customer::where('status', self::STATUS_WAITING)->get();
            $updates = [];
            
            foreach ($waitingCustomers as $customer) {
                $newPriority = $this->calculateEffectivePriority($customer);
                
                if ($newPriority !== $customer->effective_priority) {
                    $updates[] = [
                        'id' => $customer->id,
                        'old_priority' => $customer->effective_priority,
                        'new_priority' => $newPriority,
                    ];
                }
            }

            if (!empty($updates)) {
                foreach ($updates as $update) {
                    Customer::where('id', $update['id'])->update([
                        'effective_priority' => $update['new_priority']
                    ]);
                }
            }

            return count($updates);
        } catch (\Exception $e) {
            Log::error('Queue refresh error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Calculate effective priority based on waiting time
     */
    private function calculateEffectivePriority(Customer $customer)
    {
        try {
            $arrivalTime = $this->safeParseDate($customer->arrival_time);
            
            if (!$arrivalTime) {
                return $customer->effective_priority ?? self::PRIORITY_NORMAL;
            }

            $waitingMinutes = $arrivalTime->diffInMinutes(now());
            $effectivePriority = (int)($customer->effective_priority ?? self::PRIORITY_NORMAL);

            if ($effectivePriority >= self::PRIORITY_EMERGENCY) {
                return self::PRIORITY_EMERGENCY;
            }

            if ($effectivePriority === self::PRIORITY_NORMAL) {
                if ($waitingMinutes >= 90) {
                    return self::PRIORITY_EMERGENCY;
                } elseif ($waitingMinutes >= 60) {
                    return self::PRIORITY_PRIORITY;
                }
            }

            if ($effectivePriority === self::PRIORITY_PRIORITY) {
                if ($waitingMinutes >= 45) {
                    return self::PRIORITY_EMERGENCY;
                }
            }

            return $effectivePriority;
        } catch (\Exception $e) {
            Log::error('Priority calculation error: ' . $e->getMessage());
            return (int)($customer->effective_priority ?? self::PRIORITY_NORMAL);
        }
    }

    /**
     * Safely parse date to Carbon instance
     */
    private function safeParseDate($date)
    {
        try {
            if ($date instanceof Carbon) {
                return $date;
            }
            
            if ($date instanceof \DateTime) {
                return Carbon::instance($date);
            }
            
            if (is_string($date) && !empty($date)) {
                return Carbon::parse($date);
            }
            
            return null;
        } catch (\Exception $e) {
            Log::error('Date parsing error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Serve the next customer in queue
     * POST /api/queue/serve-next
     */
    public function serveNext(Request $request)
    {
        try {
            // Check if someone is already being served
            $currentServing = Customer::where('status', self::STATUS_BEING_SERVED)->first();
            
            if ($currentServing) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer ' . $currentServing->name . ' is currently being served',
                    'data' => $this->formatCustomerWithWaitingTime($currentServing)
                ], 422);
            }

            // Refresh queue priorities before serving
            $this->refreshQueuePriorities();

            // Get the next customer using the same ordering as the queue
            $nextCustomer = Customer::where('status', self::STATUS_WAITING)
                ->orderBy('effective_priority', 'desc')
                ->orderBy('arrival_time', 'asc')
                ->first();

            if (!$nextCustomer) {
                return response()->json([
                    'success' => false,
                    'message' => 'No customers in queue'
                ], 404);
            }

            // Update customer status to being_served
            $nextCustomer->update([
                'status' => self::STATUS_BEING_SERVED,
                'service_started_at' => now()->format('Y-m-d H:i:s'),
                'updated_at' => now()
            ]);

            Log::info('Customer service started', [
                'customer_id' => $nextCustomer->id,
                'customer_name' => $nextCustomer->name,
                'priority' => $nextCustomer->effective_priority
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Now serving: ' . $nextCustomer->name,
                'data' => $this->formatCustomerWithWaitingTime($nextCustomer->fresh())
            ], 200);
        } catch (\Exception $e) {
            Log::error('Serve next error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error serving next customer'
            ], 500);
        }
    }

    /**
     * Complete the current service
     * POST /api/queue/complete-current
     */
    public function completeCurrent(Request $request)
    {
        try {
            $currentServing = Customer::where('status', self::STATUS_BEING_SERVED)->first();

            if (!$currentServing) {
                return response()->json([
                    'success' => false,
                    'message' => 'No customer is currently being served'
                ], 404);
            }

            $currentServing->update([
                'status' => self::STATUS_COMPLETED,
                'service_completed_at' => now()->format('Y-m-d H:i:s'),
                'updated_at' => now()
            ]);

            Log::info('Customer service completed', [
                'customer_id' => $currentServing->id,
                'customer_name' => $currentServing->name
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Service completed for: ' . $currentServing->name
            ], 200);
        } catch (\Exception $e) {
            Log::error('Complete current error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error completing service'
            ], 500);
        }
    }

    /**
     * Manual refresh endpoint
     * POST /api/queue/refresh
     */
    public function refreshQueue()
    {
        try {
            $updatedCount = $this->refreshQueuePriorities();
            
            Cache::put('queue_last_refresh_time', now()->toDateTimeString(), 60);
            Cache::put('queue_last_refresh', now()->toDateTimeString(), 60);
            Cache::put('queue_next_refresh', now()->addSeconds(30)->toDateTimeString(), 60);

            return response()->json([
                'success' => true,
                'message' => 'Queue refreshed successfully',
                'updated_customers' => $updatedCount,
                'timestamp' => now()->toDateTimeString()
            ], 200);
        } catch (\Exception $e) {
            Log::error('Manual refresh error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error refreshing queue'
            ], 500);
        }
    }

    /**
     * Get queue statistics
     * GET /api/queue/stats
     */
    public function getStats()
    {
        try {
            $this->autoRefreshQueue();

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
                'data' => $stats,
                'last_refresh' => Cache::get('queue_last_refresh', 'Never')
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get stats error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error getting stats'
            ], 500);
        }
    }

    /**
     * Display specific customer
     * GET /api/queue/{id}
     */
    public function show($id)
    {
        try {
            $customer = Customer::find($id);

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $this->formatCustomerWithWaitingTime($customer)
            ], 200);
        } catch (\Exception $e) {
            Log::error('Show customer error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving customer'
            ], 500);
        }
    }

    /**
     * Update customer
     * PUT/PATCH /api/queue/{id}
     */
      public function update(Request $request, $id)
{
    try {
        $customer = Customer::find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'priority' => 'sometimes|integer|in:1,2,3',
            'status' => 'sometimes|integer|in:0,1,2,3'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Update priority if provided
        if ($request->has('priority')) {
            $customer->original_priority = (int)$request->priority;
            $customer->effective_priority = (int)$request->priority;
        }

        // Update status if provided (WITHOUT service timestamps)
        if ($request->has('status')) {
            $customer->status = (int)$request->status;
        }

        // Update name if provided
        if ($request->has('name')) {
            $customer->name = $request->name;
        }

        $customer->save();

        // Clear queue cache
        Cache::forget('queue_last_refresh_time');

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => $this->formatCustomerWithWaitingTime($customer->fresh())
        ], 200);
    } catch (\Exception $e) {
        Log::error('Update customer error: ' . $e->getMessage(), [
            'customer_id' => $id,
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Error updating customer: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Delete customer
     * DELETE /api/queue/{id}
     */
    public function destroy($id)
    {
        try {
            $customer = Customer::find($id);

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ], 404);
            }

            $customer->update(['status' => self::STATUS_CANCELLED]);

            Cache::forget('queue_last_refresh_time');

            return response()->json([
                'success' => true,
                'message' => 'Customer removed from queue'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Delete customer error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error removing customer'
            ], 500);
        }
    }
}