<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.show', [
            'user' => $request->user(),
            'reservations' => $request->user()->reservations()->with(['room.type', 'payments', 'invoice', 'review'])->latest()->paginate(10)->withQueryString(),
        ]);
    }

    public function invoice(Request $request, string $number): Response
    {
        $invoice = Invoice::with(['reservation.user', 'reservation.room', 'items'])
            ->where('number', $number)
            ->whereHas('reservation', fn ($query) => $query->where('user_id', $request->user()->id))
            ->firstOrFail();

        return Pdf::loadView('invoices.show', ['invoice' => $invoice, 'hotel' => Hotel::query()->first()])
            ->download($invoice->number.'.pdf');
    }
}
