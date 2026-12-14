<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    // status and serving_slot are deliberately not fillable: only QueueService changes them.
    protected $fillable = ['name', 'service', 'arrived_at', 'original_priority'];

    protected $attributes = ['status' => 'waiting'];

    protected $casts = [
        'arrived_at' => 'immutable_datetime',
        'original_priority' => Priority::class,
        'status' => Status::class,
    ];
}
