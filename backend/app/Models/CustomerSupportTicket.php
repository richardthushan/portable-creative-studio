<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerSupportTicket extends Model
{
    public const CATEGORIES = [
        'booking' => 'Bookings',
        'project' => 'Project update',
        'payment' => 'Payments',
        'account' => 'Account',
        'other' => 'Other',
    ];

    protected $fillable = ['user_id', 'subject', 'category', 'message', 'status'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(CustomerSupportReply::class, 'ticket_id')->oldest();
    }

    public function customerReplies(): HasMany
    {
        return $this->hasMany(CustomerSupportReply::class, 'ticket_id')->where('is_staff', false)->oldest();
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Other';
    }
}
