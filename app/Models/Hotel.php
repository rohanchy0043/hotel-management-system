<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Hotel extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'email', 'phone', 'address', 'city', 'country', 'hero_image',
    ];

    public function settings(): HasMany
    {
        return $this->hasMany(HotelSetting::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'hotel_amenity');
    }
}
