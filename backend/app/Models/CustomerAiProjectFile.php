<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAiProjectFile extends Model
{
    protected $fillable = ['project_id', 'parent_file_id', 'purpose', 'path', 'original_name', 'mime_type', 'size', 'image_width', 'image_height', 'sha256'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'image_width' => 'integer', 'image_height' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(CustomerAiProject::class, 'project_id');
    }

    public function parentFile(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_file_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_file_id');
    }
}
