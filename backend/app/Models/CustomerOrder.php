<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerOrder extends Model
{
    public const STATUSES = ['confirmed', 'in_progress', 'waiting_for_customer', 'completed', 'cancelled'];

    protected $fillable = [
        'customer_booking_id',
        'user_id',
        'reference',
        'status',
        'progress',
        'expected_completion_date',
        'customer_notes',
    ];

    protected function casts(): array
    {
        return [
            'expected_completion_date' => 'date',
            'progress' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(CustomerBooking::class, 'customer_booking_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(CustomerOrderUpdate::class, 'order_id')->oldest();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'in_progress' => 'In Progress',
            'waiting_for_customer' => 'Waiting for Customer',
            default => str($this->status)->title(),
        };
    }
}
