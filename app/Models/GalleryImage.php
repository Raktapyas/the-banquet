<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryImage extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'banquet_id',
        'path',
        'alt_text',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function banquet(): BelongsTo
    {
        return $this->belongsTo(Banquet::class);
    }

    public function url(): string
    {
        return str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://')
            ? $this->path
            : asset($this->path);
    }
}
