<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioMedia extends Model
{
    protected $fillable = ['upload_id', 'path', 'mime_type', 'original_name', 'title', 'description', 'is_published', 'is_cover', 'size', 'display_order'];

    protected $casts = ['is_published' => 'boolean', 'is_cover' => 'boolean'];

    public function item()
    {
        return $this->belongsTo(PortfolioItem::class, 'portfolio_item_id');
    }

    public function isVideo(): bool
    {
        return str_starts_with($this->mime_type, 'video/');
    }
}
