<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;  // Add this import
use Illuminate\Database\Eloquent\Model;

class Customer extends Model  // Change class name to singular
{
    use HasFactory;  // Now this will work

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'arrival_time',
        'original_priority',
        'effective_priority',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'arrival_time' => 'datetime',
        'original_priority' => 'integer',
        'effective_priority' => 'integer',
    ];
}