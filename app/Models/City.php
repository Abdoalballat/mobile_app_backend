<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class City extends Model
{
    protected $fillable = ['name'];

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    /** كل الملاعب في المدينة عن طريق المناطق */
    public function fields(): HasManyThrough
    {
        return $this->hasManyThrough(Field::class, Area::class);
    }
}
