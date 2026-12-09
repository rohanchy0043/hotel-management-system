<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    protected $fillable = [
        'user_id', 'room_id', 'guest_name', 'guest_email', 'guest_phone', 'reference',
        'check_in', 'check_out', 'guests', 'nights',
        'nightly_rate', 'subtotal', 'tax_amount', 'additional_charges', 'discount_amount',
        'total', 'status', 'checked_in_at', 'checked_out_at', 'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'nightly_rate' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paidAmount(): float
    {
        return (float) $this->payments->where('status', 'paid')->sum('amount');
    }

    public function balanceDue(): float
    {
        return max((float) $this->total - $this->paidAmount(), 0);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
