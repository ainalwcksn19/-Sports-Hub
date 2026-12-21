<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Reservation;
use App\Services\ReservationPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(
        private ReservationPaymentService $service
    ) {}

    // Memastikan pelanggan hanya mengakses pembayaran miliknya
    private function authorizePayment(
        Request $request,
        Reservation $reservation
    ): void {

        $customer = $request->user()->customer;

        abort_unless(
            $customer instanceof Customer,
            403
        );

        abort_unless(
            (int) $reservation->customer_id === (int) $customer->id
                && $reservation->sumber === 'online',
            404
        );
    }

    // Menyiapkan token pembayaran
    public function start(
        Request $request,
        Reservation $reservation
    ) {

        $this->authorizePayment(
            $request,
            $reservation
        );

        try {

            $payment = $this->service->start(
                $reservation
            );

            // Memastikan batas pembayaran belum berakhir setelah token dibuat
            abort_if(
                $reservation->batas_pembayaran
                    ->lessThanOrEqualTo(now()),
                422,
                'Batas pembayaran telah berakhir.'
            );

            return response()->json([
                'snap_token' => $payment->snap_token,
            ])->header('Cache-Control', 'no-store');
        } catch (ValidationException $e) {

            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {

            throw $e;
        } catch (Throwable $e) {

            Log::warning('Gagal menyiapkan pembayaran.', [
                'reservation_id' => $reservation->id,
                'error_type' => get_class($e),
            ]);

            return response()->json([
                'message' => 'Pembayaran belum dapat diproses. Silakan coba kembali.',
            ], 503);
        }
    }

    // Memperbarui status pembayaran berdasarkan server Midtrans
    public function check(
        Request $request,
        Reservation $reservation
    ) {

        $this->authorizePayment(
            $request,
            $reservation
        );

        try {

            $this->service->sync(
                $reservation
            );

            return redirect()
                ->route('booking.show', $reservation)
                ->with(
                    'info',
                    'Status pembayaran telah diperiksa.'
                );
        } catch (Throwable $e) {

            Log::warning('Gagal memeriksa pembayaran.', [
                'reservation_id' => $reservation->id,
                'error_type' => get_class($e),
            ]);

            return redirect()
                ->route('booking.show', $reservation)
                ->with(
                    'error',
                    'Status pembayaran belum dapat dipastikan. Silakan periksa kembali.'
                );
        }
    }
}
