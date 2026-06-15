<?php

namespace App\Listeners;

use App\Models\Reservation;
use Illuminate\Auth\Events\Verified;

class LinkGuestReservationsToVerifiedCustomer
{
    public function handle(Verified $event): void
    {
        if (! $event->user->hasRole('guest')) {
            return;
        }

        Reservation::query()
            ->whereNull('user_id')
            ->whereRaw('LOWER(guest_email) = ?', [mb_strtolower($event->user->email)])
            ->update(['user_id' => $event->user->id]);
    }
}
