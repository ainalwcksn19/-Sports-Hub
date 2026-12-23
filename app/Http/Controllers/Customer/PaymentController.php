<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function pay(Reservation $reservation)
    {
        $customer = Auth::user()->customer;
        abort_unless($customer && (int) $reservation->customer_id === (int) $customer->id, 403);

        if (! $reservation->paid_at) {
            $reservation->forceFill(['payment_method' => 'qris', 'paid_at' => now()])->save();
        }

        return redirect()->route('reservations.index')->with('success', 'Pembayaran simulasi berhasil.');
    }
}