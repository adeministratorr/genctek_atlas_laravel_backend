<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Upload extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'disk', 'path', 'url', 'category', 'visibility',
        'original_name', 'mime_type', 'size', 'original_size', 'width',
        'height', 'is_optimized', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_optimized' => 'boolean',
            'metadata' => 'array',
            'width' => 'integer',
            'height' => 'integer',
            'size' => 'integer',
            'original_size' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
