<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAiProject extends Model
{
    protected $fillable = ['user_id', 'service_slug', 'studio_type', 'editing_options', 'instructions', 'status', 'staff_notes', 'result_path', 'result_name'];

    protected function casts(): array
    {
        return ['editing_options' => 'array'];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'in_progress' => 'In Progress',
            default => str($this->status)->title(),
        };
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(CustomerAiProjectFile::class, 'project_id');
    }

    public function originalImages(): HasMany
    {
        return $this->files()->where('purpose', 'original');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CustomerAiProjectMessage::class, 'project_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }
}
