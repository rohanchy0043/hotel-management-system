<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentReceiptController extends Controller
{
    public function __invoke(Request $request, Payment $payment): Response
    {
        $payment->loadMissing(['reservation.user', 'reservation.room']);
        $user = $request->user();
        $isReservationOwner = $user->hasRole('guest')
            && $payment->reservation->user_id === $user->id;
        $canRecordPayments = $user->hasPermission('record-payments');

        abort_unless($payment->status === 'paid' && ($isReservationOwner || $canRecordPayments), 404);

        return Pdf::loadView('payments.receipt', [
            'payment' => $payment,
            'hotel' => Hotel::query()->first(),
        ])->download($payment->reference.'.pdf');
    }
}
