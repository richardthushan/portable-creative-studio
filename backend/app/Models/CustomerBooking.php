<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CustomerBooking extends Model
{
    protected $fillable = [
        'user_id',
        'service_slug',
        'service_name',
        'preferred_date',
        'details',
        'status',
    ];

    protected function casts(): array
    {
        return ['preferred_date' => 'date'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order(): HasOne
    {
        return $this->hasOne(CustomerOrder::class, 'customer_booking_id');
    }
}
