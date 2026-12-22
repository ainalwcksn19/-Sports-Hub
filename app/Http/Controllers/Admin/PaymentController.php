<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\ReservationPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class PaymentController extends Controller
{
    // Menggunakan service untuk memproses status pembayaran
    public function __construct(
        private ReservationPaymentService $service
    ) {}

    // Menampilkan daftar transaksi pembayaran
    public function index(Request $request)
    {
        // Memvalidasi parameter pencarian dan filter
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => [
                'nullable',
                Rule::in(array_keys(Payment::STATUS_LABELS)),
            ],
            'tanggal' => 'nullable|date_format:Y-m-d',
        ]);

        // Mengambil pembayaran beserta reservasi, pelanggan, dan lapangan
        $query = Payment::with([
            'reservation.customer',
            'reservation.field',
        ]);

        // Mencari transaksi berdasarkan informasi pembayaran
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {

            $query->where(function ($query) use ($search) {

                // Pencarian berdasarkan identitas transaksi
                $query->where(
                    'order_id',
                    'like',
                    '%' . $search . '%'
                );

                // Pencarian berdasarkan nama pelanggan
                $query->orWhereHas(
                    'reservation.customer',
                    function ($customer) use ($search) {

                        $customer->where(
                            'nama',
                            'like',
                            '%' . $search . '%'
                        );
                    }
                );

                // Pencarian berdasarkan nama lapangan
                $query->orWhereHas(
                    'reservation.field',
                    function ($field) use ($search) {

                        $field->where(
                            'nama',
                            'like',
                            '%' . $search . '%'
                        );
                    }
                );

                // Pencarian berdasarkan nomor reservasi
                $number = ltrim($search, '#');

                if (
                    ctype_digit($number)
                    && strlen($number) <= 18
                ) {

                    $query->orWhere(
                        'reservation_id',
                        $number
                    );
                }
            });
        }

        // Memfilter berdasarkan status pembayaran
        if (!empty($filters['status'])) {

            $query->where(
                'status',
                $filters['status']
            );
        }

        // Memfilter tanggal transaksi berdasarkan waktu operasional
        if (!empty($filters['tanggal'])) {

            $start = \Carbon\CarbonImmutable::parse(
                $filters['tanggal'],
                config('fields.timezone')
            )->startOfDay();

            $query->where(
                'created_at',
                '>=',
                $start->utc()
            )->where(
                'created_at',
                '<',
                $start->addDay()->utc()
            );
        }

        // Mengurutkan transaksi terbaru dan membagi halaman
        $payments = $query
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $statusLabels = Payment::STATUS_LABELS;

        return view('admin.payments.index', compact(
            'payments',
            'filters',
            'statusLabels'
        ));
    }

    // Menampilkan detail transaksi pembayaran
    public function show(Payment $payment)
    {
        $payment->load([
            'reservation.customer',
            'reservation.field',
        ]);

        return view('admin.payments.show', compact(
            'payment'
        ));
    }

    // Memeriksa status pembayaran melalui server Midtrans
    public function check(Payment $payment)
    {
        // Memastikan transaksi memenuhi syarat pemeriksaan
        if (!$payment->canCheckStatus()) {

            return redirect()
                ->route('admin.payments.show', $payment)
                ->with(
                    'warning',
                    'Transaksi tidak dapat disinkronkan secara otomatis.'
                );
        }

        try {

            // Menyinkronkan pembayaran menggunakan service reservasi
            $result = $this->service->sync(
                $payment->reservation
            );

            // Menangani pembayaran yang tidak ditemukan
            if (!$result) {

                return redirect()
                    ->route('admin.payments.show', $payment)
                    ->with(
                        'warning',
                        'Data pembayaran tidak ditemukan.'
                    );
            }

            // Memberikan informasi jika diperlukan peninjauan
            if ($result->status === 'perlu_tinjau') {

                return redirect()
                    ->route('admin.payments.show', $payment)
                    ->with(
                        'warning',
                        'Transaksi memerlukan peninjauan admin.'
                    );
            }

            // Menampilkan status pembayaran yang tersimpan
            return redirect()
                ->route('admin.payments.show', $payment)
                ->with(
                    'info',
                    'Pemeriksaan selesai. Status pembayaran: '
                        . $result->statusLabel() . '.'
                );
        } catch (Throwable $e) {

            // Mencatat kegagalan tanpa membocorkan kredensial Midtrans
            Log::warning('Admin gagal memeriksa pembayaran.', [
                'payment_id' => $payment->id,
                'error_type' => get_class($e),
            ]);

            return redirect()
                ->route('admin.payments.show', $payment)
                ->with(
                    'error',
                    'Status pembayaran belum dapat dipastikan. Silakan coba kembali.'
                );
        }
    }
}
