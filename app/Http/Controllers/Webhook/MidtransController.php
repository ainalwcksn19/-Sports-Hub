<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\ReservationPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class MidtransController extends Controller
{
    // Menerima pemberitahuan perubahan status pembayaran
    public function __invoke(
        Request $request,
        MidtransService $midtrans,
        ReservationPaymentService $service
    ) {
        // Memvalidasi data pemberitahuan pembayaran
        $data = $request->validate([
            'order_id' => 'required|string|max:50',
            'status_code' => 'required|string|max:10',
            'gross_amount' => 'required|string|max:30',
            'signature_key' => 'required|string|size:128',
        ]);

        // Memastikan pemberitahuan berasal dari Midtrans
        abort_unless(
            $midtrans->validSignature($data),
            403,
            'Signature pembayaran tidak valid.'
        );

        // Mencari pembayaran berdasarkan nomor transaksi
        $payment = Payment::query()
            ->where('provider', 'midtrans')
            ->where('order_id', $data['order_id'])
            ->firstOrFail();

        try {
            // Memeriksa status pembayaran langsung ke Midtrans
            $service->sync($payment->reservation);

            return response()->json([
                'message' => 'Notifikasi pembayaran berhasil diproses.',
            ]);
        } catch (Throwable $e) {

            Log::warning('Notifikasi Midtrans gagal diproses.', [
                'order_id' => $payment->order_id,
                'exception' => $e::class,
            ]);

            return response()->json([
                'message' => 'Pembayaran belum dapat diverifikasi.',
            ], 503);
        }
    }
}
