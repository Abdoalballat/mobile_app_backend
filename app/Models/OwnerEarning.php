<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerEarning extends Model
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_PAID_OUT  = 'paid_out';

    protected $fillable = ['owner_id', 'booking_id', 'gross', 'commission', 'net', 'status'];

    protected function casts(): array
    {
        return [
            'gross'      => 'integer',
            'commission' => 'integer',
            'net'        => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
