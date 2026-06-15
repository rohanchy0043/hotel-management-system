<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Room extends Model
{
    protected $fillable = [
        'room_type_id', 'name', 'number', 'description', 'capacity', 'bed_type',
        'price_per_night', 'status', 'is_active', 'cover_image',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price_per_night' => 'decimal:2'];
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return Str::startsWith($this->cover_image, ['http://', 'https://'])
            ? $this->cover_image
            : Storage::disk('public')->url($this->cover_image);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(RoomType::class, 'room_type_id');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'room_amenity');
    }

    public function images(): HasMany
    {
        return $this->hasMany(RoomImage::class)->orderBy('sort_order');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function housekeepingTasks(): HasMany
    {
        return $this->hasMany(HousekeepingTask::class);
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function scopeAvailableFor(Builder $query, string $checkIn, string $checkOut): Builder
    {
        $query->where('is_active', true)
            ->whereNotIn('status', ['maintenance', 'out_of_service']);

        if ($checkIn <= today()->toDateString()) {
            $query->whereNotIn('status', ['occupied', 'reserved', 'cleaning']);
        }

        return $query
            ->whereDoesntHave('reservations', function (Builder $reservations) use ($checkIn, $checkOut) {
                $reservations->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                    ->where('check_in', '<', $checkOut)
                    ->where('check_out', '>', $checkIn);
            });
    }
}
