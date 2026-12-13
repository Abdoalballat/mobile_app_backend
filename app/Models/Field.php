<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Field extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING  = 'pending';
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'owner_id', 'area_id', 'name', 'description', 'address',
        'latitude', 'longitude', 'price_per_hour', 'slot_minutes', 'status',
    ];

    protected function casts(): array
    {
        return [
            'latitude'       => 'float',
            'longitude'      => 'float',
            'price_per_hour' => 'integer',
            'slot_minutes'   => 'integer',
        ];
    }

    // ---------- Relations ----------

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(FieldPhoto::class)->orderBy('sort_order');
    }

    /** صورة الغلاف (أول واحدة is_cover، وإلا أول صورة) */
    public function coverPhoto(): HasOne
    {
        return $this->hasOne(FieldPhoto::class)
            ->ofMany(['is_cover' => 'max', 'id' => 'min']);
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(FieldWorkingHour::class);
    }

    public function blockedSlots(): HasMany
    {
        return $this->hasMany(FieldBlockedSlot::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // ---------- Scopes ----------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeInArea(Builder $query, int $areaId): Builder
    {
        return $query->where('area_id', $areaId);
    }

    /** البحث بالقرب من إحداثيات (Haversine) - المسافة بالكيلومتر */
    public function scopeNear(Builder $query, float $lat, float $lng, float $radiusKm = 10): Builder
    {
        $haversine = '(6371 * acos(least(1, cos(radians(?)) * cos(radians(latitude))
            * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))))';

        return $query
            ->select('fields.*')
            ->selectRaw("{$haversine} AS distance_km", [$lat, $lng, $lat])
            ->whereRaw("{$haversine} <= ?", [$lat, $lng, $lat, $radiusKm])
            ->orderBy('distance_km');
    }
}
