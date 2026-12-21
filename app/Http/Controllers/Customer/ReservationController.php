<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Reservation;
use App\Services\ReservationPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReservationController extends Controller
{
    public function __construct(
        private ReservationPaymentService $service
    ) {}

    // Menampilkan riwayat reservasi milik pelanggan
    public function index(Request $request)
    {
        $customer = $request->user()->customer;

        abort_unless(
            $customer instanceof Customer,
            403
        );

        // Memvalidasi pencarian dan filter reservasi
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => [
                'nullable',
                Rule::in(Reservation::STATUSES),
            ],
        ]);

        // Mengambil reservasi milik pelanggan yang sedang login
        $query = $customer->reservations()
            ->with(['field', 'payment']);

        // Mencari reservasi berdasarkan nama lapangan atau nomor reservasi
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {

            $query->where(function ($query) use ($search) {

                $query->whereHas('field', function ($field) use ($search) {

                    $field->where(
                        'nama',
                        'like',
                        '%' . $search . '%'
                    );
                });

                $number = ltrim($search, '#');

                if (ctype_digit($number) && strlen($number) <= 18) {

                    $query->orWhere(
                        'reservations.id',
                        $number
                    );
                }
            });
        }

        // Memfilter reservasi berdasarkan status
        if (!empty($filters['status'])) {

            $query->historyStatus($filters['status']);
        }

        // Mengurutkan reservasi berdasarkan data terbaru
        $reservations = $query
            ->latest('reservations.id')
            ->paginate(10)
            ->withQueryString();

        // Menampilkan halaman riwayat reservasi
        return view('reservations.index', compact(
            'reservations',
            'filters'
        ));
    }

    // Membatalkan reservasi online milik pelanggan
    public function cancel(
        Request $request,
        Reservation $reservation
    ) {

        $customer = $request->user()->customer;

        abort_unless(
            $customer instanceof Customer,
            403
        );

        // Memastikan pelanggan hanya dapat membatalkan reservasi miliknya
        abort_unless(
            (int) $reservation->customer_id === (int) $customer->id
                && $reservation->sumber === 'online',
            404
        );

        try {

            $reservation = $this->service->cancel($reservation);

            // Menampilkan hasil pembatalan yang sudah terverifikasi
            if ($reservation->status === 'batal') {

                return redirect()
                    ->route('booking.show', $reservation)
                    ->with(
                        'success',
                        'Reservasi berhasil dibatalkan.'
                    );
            }

            // Menangani pembayaran yang ternyata sudah berhasil
            if ($reservation->status === 'dipesan') {

                return redirect()
                    ->route('booking.show', $reservation)
                    ->with(
                        'info',
                        'Pembayaran telah berhasil sehingga reservasi tidak dapat dibatalkan.'
                    );
            }

            // Menangani reservasi yang sudah kedaluwarsa
            if ($reservation->status === 'kedaluwarsa') {

                return redirect()
                    ->route('booking.show', $reservation)
                    ->with(
                        'info',
                        'Reservasi telah kedaluwarsa.'
                    );
            }

            return redirect()
                ->route('booking.show', $reservation)
                ->with(
                    'warning',
                    'Pembatalan belum dapat dipastikan. Silakan periksa kembali status pembayaran.'
                );
        } catch (ValidationException $e) {

            return redirect()
                ->route('booking.show', $reservation)
                ->with(
                    'error',
                    $e->errors()['payment'][0]
                        ?? 'Reservasi tidak dapat dibatalkan.'
                );
        } catch (Throwable $e) {

            Log::warning('Pembatalan reservasi gagal.', [
                'reservation_id' => $reservation->id,
                'error_type' => get_class($e),
            ]);

            return redirect()
                ->route('booking.show', $reservation)
                ->with(
                    'error',
                    'Pembatalan belum dapat diproses. Silakan coba kembali.'
                );
        }
    }
}
