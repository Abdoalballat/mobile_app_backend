<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED   = 'expired';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'field_id', 'player_id', 'booking_date', 'start_time', 'end_time',
        'starts_at', 'ends_at', 'total_price', 'status', 'expires_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'starts_at'    => 'datetime',
            'ends_at'      => 'datetime',
            'expires_at'   => 'datetime',
            'cancelled_at' => 'datetime',
            'total_price'  => 'integer',
        ];
    }

    // ---------- Relations ----------

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class)->withTrashed();
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player_id')->withTrashed();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function ownerEarning(): HasOne
    {
        return $this->hasOne(OwnerEarning::class);
    }

    // ---------- Scopes ----------

    /** الحجوزات اللي شاغلة الميعاد: مؤكدة، أو pending ولسه ما انتهتش */
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', self::STATUS_CONFIRMED)
              ->orWhere(function (Builder $q) {
                  $q->where('status', self::STATUS_PENDING)
                    ->where('expires_at', '>', now());
              });
        });
    }

    /** الحجوزات اللي بتتقاطع مع فترة معينة */
    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->where('starts_at', '<', $end)
                     ->where('ends_at', '>', $start);
    }

    /** الـ pending اللي خلص وقتها (للـ job بتاع الإكسباير) */
    public function scopeExpirable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
                     ->where('expires_at', '<=', now());
    }
}
