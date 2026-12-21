<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\Field;
use App\Models\Reservation;
use App\Services\EquipmentStockService;
use App\Services\ReservationScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    // Service pengelolaan jadwal dan ketersediaan peralatan
    public function __construct(
        private ReservationScheduleService $schedule,
        private EquipmentStockService $stock
    ) {}

    // Aturan validasi jadwal booking
    private function scheduleRules(): array
    {
        return [
            'tanggal' => 'required|date_format:Y-m-d',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
        ];
    }

    // Menghitung durasi berdasarkan jam mulai dan jam selesai
    private function duration(array $data): int
    {
        return (int) substr($data['jam_selesai'], 0, 2)
            - (int) substr($data['jam_mulai'], 0, 2);
    }

    // Menentukan batas pembayaran dan memastikan jadwal masih memungkinkan
    private function paymentDeadline(array $data): CarbonImmutable
    {
        $this->schedule->assertFutureStart(
            $data['tanggal'],
            $data['jam_mulai']
        );

        $minutes = (int) config(
            'fields.payment_timeout_minutes'
        );

        $deadline = CarbonImmutable::now()
            ->addMinutes($minutes);

        $startTime = CarbonImmutable::parse(
            $data['tanggal'] . ' ' . $data['jam_mulai'],
            config('fields.timezone')
        );

        if ($startTime->lessThanOrEqualTo($deadline)) {
            throw ValidationException::withMessages([
                'jam_mulai' => "Booking online harus dilakukan lebih dari {$minutes} menit sebelum jadwal bermain.",
            ]);
        }

        return $deadline;
    }

    // Memvalidasi total biaya berdasarkan kapasitas kolom database
    private function validateTotal(float $total): void
    {
        if ($total <= 0 || $total > 9999999999.99) {
            throw ValidationException::withMessages([
                'total_biaya' => 'Total biaya reservasi tidak valid.',
            ]);
        }
    }

    // CREATE: Menampilkan form booking pelanggan
    public function create(Request $request, Field $field)
    {
        abort_unless($field->status === 'aktif', 404);

        $customer = $request->user()->customer;

        abort_unless(
            $customer instanceof Customer,
            403,
            'Data pelanggan tidak ditemukan.'
        );

        try {

            // Memvalidasi jadwal yang dikirim dari halaman detail lapangan
            $data = Validator::make(
                $request->query(),
                $this->scheduleRules()
            )->validate();

            // Memastikan lapangan masih tersedia
            $this->schedule->assertAvailable(
                $field,
                $data['tanggal'],
                $data['jam_mulai'],
                $data['jam_selesai']
            );

            $this->paymentDeadline($data);
        } catch (ValidationException $e) {

            return redirect()
                ->route('fields.show', $field)
                ->with(
                    'error',
                    $e->validator->errors()->first()
                );
        }

        // Menghitung durasi dan biaya lapangan
        $duration = $this->duration($data);

        $fieldCost = round(
            (float) $field->tarif_per_jam * $duration,
            2
        );

        // Mengambil peralatan yang dapat disewa pada jadwal tersebut
        $equipments = Equipment::query()
            ->where('kondisi', '!=', 'rusak_berat')
            ->orderBy('nama')
            ->get()
            ->map(function (Equipment $equipment) use ($data) {

                return [
                    'equipment' => $equipment,

                    'available' => $this->stock->availableFor(
                        $equipment,
                        $data['tanggal'],
                        $data['jam_mulai'],
                        $data['jam_selesai']
                    ),
                ];
            });

        return view('booking.create', compact(
            'field',
            'customer',
            'data',
            'duration',
            'fieldCost',
            'equipments'
        ));
    }

    // STORE: Menyimpan reservasi online pelanggan
    public function store(Request $request, Field $field)
    {
        $data = $request->validate(
            array_merge(
                $this->scheduleRules(),
                [
                    'equipment' => 'nullable|array',
                    'equipment.*' => 'nullable|integer|min:0|max:1000',
                ]
            )
        );

        // Menyeragamkan data peralatan yang dipilih
        $items = $this->stock->normalize(
            $data['equipment'] ?? null
        );

        $userId = $request->user()->id;

        $reservation = DB::transaction(function () use (
            $data,
            $items,
            $field,
            $userId
        ) {

            // Mengambil pelanggan berdasarkan akun yang sedang login
            $customer = Customer::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $customer instanceof Customer,
                403,
                'Data pelanggan tidak ditemukan.'
            );

            // Mengunci lapangan selama proses booking
            $lockedField = Field::query()
                ->lockForUpdate()
                ->findOrFail($field->id);

            // Memeriksa ulang ketersediaan lapangan
            $this->schedule->assertAvailable(
                $lockedField,
                $data['tanggal'],
                $data['jam_mulai'],
                $data['jam_selesai'],
                null,
                true
            );

            $deadline = $this->paymentDeadline($data);

            // Menghitung biaya dari tarif yang tersimpan pada database
            $duration = $this->duration($data);

            $fieldCost = round(
                (float) $lockedField->tarif_per_jam * $duration,
                2
            );

            $this->validateTotal($fieldCost);

            // Menyimpan data reservasi dengan status menunggu pembayaran
            $reservation = Reservation::create([
                'customer_id' => $customer->id,
                'field_id' => $lockedField->id,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'sumber' => 'online',
                'status' => 'menunggu_pembayaran',
                'total_biaya' => $fieldCost,
                'batas_pembayaran' => $deadline,
            ]);

            // Memeriksa dan menyimpan peralatan yang dipesan
            $equipmentCost = $this->stock->reserve(
                $reservation,
                $items
            );

            // Menghitung total biaya reservasi
            $total = round(
                $fieldCost + $equipmentCost,
                2
            );

            $this->validateTotal($total);

            // Menentukan kembali batas pembayaran setelah validasi stok selesai
            $deadline = $this->paymentDeadline($data);

            $reservation->update([
                'total_biaya' => $total,
                'batas_pembayaran' => $deadline,
            ]);

            return $reservation;
        }, 3);

        return redirect()
            ->route('booking.show', $reservation)
            ->with(
                'success',
                'Booking berhasil dibuat dan menunggu pembayaran.'
            );
    }

    // SHOW: Menampilkan konfirmasi booking
    public function show(
        Request $request,
        Reservation $reservation
    ) {

        $customer = $request->user()->customer;

        abort_unless(
            $customer instanceof Customer,
            403
        );

        // Memastikan pelanggan hanya melihat booking miliknya sendiri
        abort_unless(
            (int) $reservation->customer_id === (int) $customer->id
                && $reservation->sumber === 'online',
            404
        );

        // Mengambil data lapangan, peralatan, dan pembayaran
        $reservation->load([
            'field',
            'equipments',
            'payment',
        ]);

        $payment = $reservation->payment;

        // Menghitung rincian biaya dari data yang tersimpan
        $equipmentCost = $this->stock->subtotal(
            $reservation
        );

        $fieldCost = (float) $reservation->total_biaya
            - $equipmentCost;

        // Menghitung du­rasi bermain
        $duration = $this->duration([
            'jam_mulai' => $reservation->jam_mulai,
            'jam_selesai' => $reservation->jam_selesai,
        ]);

        // Memeriksa batas waktu pembayaran
        $deadlinePassed =
            $reservation->batas_pembayaran !== null
            && $reservation->batas_pembayaran
            ->lessThanOrEqualTo(now());

        // Memeriksa apakah Midtrans masih memproses transaksi
        $checkingPayment =
            $reservation->status === 'menunggu_pembayaran'
            && $deadlinePassed
            && $payment?->status === 'menunggu';

        // Menentukan status kedaluwarsa yang ditampilkan
        $expired =
            $reservation->status === 'kedaluwarsa'
            || (
                $reservation->status === 'menunggu_pembayaran'
                && $deadlinePassed
                && !$checkingPayment
            );

        return view('booking.show', compact(
            'reservation',
            'customer',
            'duration',
            'fieldCost',
            'equipmentCost',
            'payment',
            'deadlinePassed',
            'checkingPayment',
            'expired'
        ));
    }
}
