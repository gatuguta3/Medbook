<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;  // Add this import
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'arrival_time',
        'original_priority',
        'effective_priority',
        'status',
        'service_started_at',
        'service_completed_at',
    ];

    protected $casts = [
        'arrival_time' => 'datetime',
        'service_started_at' => 'datetime',
        'service_completed_at' => 'datetime',
        'original_priority' => 'integer',
        'effective_priority' => 'integer',
        'status' => 'integer',  // Cast status to integer
    ];

    // Status constants for easy reference
    const STATUS_WAITING = 0;
    const STATUS_BEING_SERVED = 1;
    const STATUS_COMPLETED = 2;
    const STATUS_CANCELLED = 3;

    // Helper methods
    public function isWaiting()
    {
        return $this->status === self::STATUS_WAITING;
    }

    public function isBeingServed()
    {
        return $this->status === self::STATUS_BEING_SERVED;
    }

    public function isCompleted()
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled()
    {
        return $this->status === self::STATUS_CANCELLED;
    }
}