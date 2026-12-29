<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAiProjectMessage extends Model
{
    protected $fillable = ['project_id', 'user_id', 'sender_role', 'content', 'editing_options', 'edited_at'];

    protected function casts(): array
    {
        return [
            'editing_options' => 'array',
            'edited_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(CustomerAiProject::class, 'project_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
