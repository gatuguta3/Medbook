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
        'service_type',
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

      // Service type constants (optional - you can use strings)
    const SERVICE_GENERAL = 'general';
    const SERVICE_CONSULTATION = 'consultation';
    const SERVICE_FOLLOW_UP = 'follow_up';
    const SERVICE_EMERGENCY = 'emergency';
    const SERVICE_PRESCRIPTION = 'prescription';
    const SERVICE_LAB_TEST = 'lab_test';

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