<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\Guest;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function quote(Room $room, string $checkIn, string $checkOut): array
    {
        $nights = (int) now()->parse($checkIn)->diffInDays(now()->parse($checkOut));
        $subtotal = round((float) $room->price_per_night * $nights, 2);
        $taxPercent = (float) Hotel::query()->first()?->settings()->where('key', 'tax_percent')->value('value') ?? 0;
        $tax = round($subtotal * $taxPercent / 100, 2);

        return [
            'nights' => $nights,
            'subtotal' => $subtotal,
            'tax_percent' => $taxPercent,
            'tax' => $tax,
            'total' => $subtotal + $tax,
        ];
    }

    /**
     * @param array{name: string, email: string, phone?: string|null}|null $guestDetails
     */
    public function create(
        ?User $guest,
        int $roomId,
        string $checkIn,
        string $checkOut,
        int $guests,
        ?User $createdBy = null,
        ?array $guestDetails = null,
    ): Reservation
    {
        $guestDetails ??= $guest ? [
            'name' => $guest->name,
            'email' => $guest->email,
            'phone' => $guest->phone,
        ] : null;

        if ($guestDetails === null) {
            throw ValidationException::withMessages(['guest_email' => 'Guest contact details are required.']);
        }

        return DB::transaction(function () use ($guest, $roomId, $checkIn, $checkOut, $guests, $createdBy, $guestDetails) {
            if ($guest !== null) {
                Guest::firstOrCreate(['user_id' => $guest->id]);
            }

            $room = Room::query()->lockForUpdate()->findOrFail($roomId);

            $unavailableToday = $checkIn <= today()->toDateString()
                && in_array($room->status, ['occupied', 'reserved', 'cleaning'], true);
            if (! $room->is_active || $unavailableToday || in_array($room->status, ['maintenance', 'out_of_service'], true)) {
                throw ValidationException::withMessages(['room' => 'This room is not available for booking.']);
            }

            if ($guests > $room->capacity) {
                throw ValidationException::withMessages(['guests' => 'The selected room does not have capacity for this party.']);
            }

            $overlap = $room->reservations()
                ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                ->where('check_in', '<', $checkOut)
                ->where('check_out', '>', $checkIn)
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['room' => 'This room has just been reserved for those dates. Please choose another room.']);
            }

            $quote = $this->quote($room, $checkIn, $checkOut);

            $reservation = Reservation::create([
                'user_id' => $guest?->id,
                'room_id' => $room->id,
                'guest_name' => $guestDetails['name'],
                'guest_email' => $guestDetails['email'],
                'guest_phone' => $guestDetails['phone'] ?? null,
                'reference' => 'SE-'.Str::upper(Str::random(8)),
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => $guests,
                'nights' => $quote['nights'],
                'nightly_rate' => $room->price_per_night,
                'subtotal' => $quote['subtotal'],
                'tax_amount' => $quote['tax'],
                'total' => $quote['total'],
                'status' => 'pending',
            ]);

            $invoice = Invoice::create([
                'reservation_id' => $reservation->id,
                'number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'total' => $reservation->total,
                'issued_at' => now(),
            ]);

            $invoice->items()->createMany([
                [
                    'description' => $room->name.' · '.$quote['nights'].' night'.($quote['nights'] === 1 ? '' : 's'),
                    'quantity' => $quote['nights'],
                    'unit_price' => $room->price_per_night,
                    'amount' => $quote['subtotal'],
                ],
                [
                    'description' => 'Tax ('.$quote['tax_percent'].'%)',
                    'quantity' => 1,
                    'unit_price' => $quote['tax'],
                    'amount' => $quote['tax'],
                ],
            ]);
            ActivityLog::create([
                'user_id' => $createdBy?->id ?? $guest?->id,
                'action' => 'reservation.created',
                'subject_type' => Reservation::class,
                'subject_id' => $reservation->id,
                'metadata' => ['reference' => $reservation->reference],
            ]);

            return $reservation->load(['room.type', 'user', 'invoice']);
        }, attempts: 3);
    }
}
