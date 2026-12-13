<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FieldPhoto extends Model
{
    protected $fillable = [
        'field_id', 'imagekit_file_id', 'url', 'thumbnail_url', 'is_cover', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_cover'   => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
