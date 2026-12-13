<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const ROLE_PLAYER = 'player';
    public const ROLE_OWNER  = 'owner';
    public const ROLE_ADMIN  = 'admin';

    protected $fillable = ['name', 'phone', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // ---------- Relations ----------

    /** الملاعب اللي يملكها (للأونر) */
    public function fields(): HasMany
    {
        return $this->hasMany(Field::class, 'owner_id');
    }

    /** الحجوزات اللي عملها (للاعب) */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'player_id');
    }

    /** أرباحه (للأونر) */
    public function earnings(): HasMany
    {
        return $this->hasMany(OwnerEarning::class, 'owner_id');
    }

    // ---------- Helpers ----------

    public function isPlayer(): bool { return $this->role === self::ROLE_PLAYER; }
    public function isOwner(): bool  { return $this->role === self::ROLE_OWNER; }
    public function isAdmin(): bool  { return $this->role === self::ROLE_ADMIN; }
}
