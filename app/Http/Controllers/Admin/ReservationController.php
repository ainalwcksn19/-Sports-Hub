<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Reservation;
use App\Models\Field;
use App\Models\Equipment;
use App\Services\EquipmentStockService;
use App\Services\ReservationScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    // Service pengelolaan jadwal dan peralatan
    public function __construct(
        private EquipmentStockService $stock,
        private ReservationScheduleService $schedule
    ) {}

    // Mengambil daftar lapangan dan tarif
    private function fields(?Reservation $reservation = null)
    {
        $fields = DB::table('fields')
            ->select([
                'id',
                'status',
                'nama as display_name',
                'tarif_per_jam as hourly_rate',
            ])
            ->orderBy('nama')
            ->get();

        // Menampilkan tarif historis pada lapangan yang sudah dipesan
        if ($reservation) {

            $rate = $this->historicalRate($reservation);

            foreach ($fields as $field) {
                if ($field->id == $reservation->field_id) {
                    $field->hourly_rate = $rate;
                }
            }
        }

        return $fields;
    }

    // Mengambil daftar peralatan dan tarif sebelumnya
    private function equipmentOptions(
        ?Reservation $reservation = null
    ) {

        $equipments = Equipment::orderBy('nama')->get();

        if ($reservation) {

            $rates = $this->stock->rates($reservation);

            foreach ($equipments as $equipment) {
                if (isset($rates[$equipment->id])) {
                    $equipment->tarif =
                        $rates[$equipment->id];
                }
            }
        }

        return $equipments;
    }

    // Memvalidasi data reservasi offline
    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_id' =>
            'required|integer|exists:customers,id',

            'field_id' =>
            'required|integer|exists:fields,id',

            'tanggal' =>
            'required|date_format:Y-m-d',

            'jam_mulai' =>
            'required|date_format:H:i',

            'jam_selesai' =>
            'required|date_format:H:i|after:jam_mulai',

            'status' => [
                'required',
                Rule::in([
                    'dipesan',
                    'selesai',
                    'batal',
                ]),
            ],

            'equipment' => 'nullable|array',

            'equipment.*' =>
            'nullable|integer|min:0|max:1000',
        ]);
    }

    // Menghitung durasi penggunaan lapangan
    private function duration(
        string $start,
        string $end
    ): float {

        $startParts = explode(':', $start);

        $endParts = explode(':', $end);

        $startMinutes =
            (int) $startParts[0] * 60
            + (int) $startParts[1];

        $endMinutes =
            (int) $endParts[0] * 60
            + (int) $endParts[1];

        return ($endMinutes - $startMinutes) / 60;
    }

    // Menghitung tarif lapangan dari riwayat transaksi
    private function historicalRate(
        Reservation $reservation
    ): float {

        $equipmentCost = $this->stock->subtotal(
            $reservation
        );

        $fieldCost = (float) $reservation->total_biaya
            - $equipmentCost;

        $duration = $this->duration(
            $reservation->jam_mulai,
            $reservation->jam_selesai
        );

        return $duration > 0
            ? max(0, $fieldCost / $duration)
            : (float) $reservation->field->tarif_per_jam;
    }

    // Menghitung biaya penggunaan lapangan
    private function totalBiaya(
        float $rate,
        string $start,
        string $end
    ): float {

        return round(
            $rate * $this->duration($start, $end),
            2
        );
    }

    // Memastikan total biaya sesuai kapasitas kolom database
    private function validateTotal(float $total): void
    {
        if (
            $total < 0 ||
            $total > 9999999999.99
        ) {
            throw ValidationException::withMessages([
                'field_id' =>
                'Total biaya reservasi melebihi batas yang dapat disimpan.',
            ]);
        }
    }

    // Membatasi perubahan reservasi yang sudah berakhir
    private function assertEditable(
        Reservation $reservation
    ): void {

        if ($reservation->sumber !== 'offline') {
            throw ValidationException::withMessages([
                'status' =>
                'Reservasi online harus diproses melalui alur pembayaran.',
            ]);
        }

        if ($reservation->status !== 'dipesan') {
            throw ValidationException::withMessages([
                'status' =>
                'Reservasi yang sudah berakhir tidak dapat diperbarui.',
            ]);
        }
    }

    // READ: Menampilkan daftar reservasi
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'tanggal' => 'nullable|date_format:Y-m-d',
            'status' => [
                'nullable',
                Rule::in(Reservation::STATUSES),
            ],
        ]);

        $query = Reservation::with('customer')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai');

        if (!empty($filters['search'])) {

            $search = $filters['search'];

            $query->whereHas(
                'customer',
                function ($query) use ($search) {
                    $query
                        ->where('nama', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%");
                }
            );
        }

        if (!empty($filters['tanggal'])) {
            $query->whereDate(
                'tanggal',
                $filters['tanggal']
            );
        }

        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        $reservations = $query
            ->paginate(10)
            ->withQueryString();

        $fieldNames = Field::pluck('nama', 'id');

        return view(
            'admin.reservations.index',
            compact('reservations', 'fieldNames')
        );
    }

    // CREATE: Menampilkan form tambah reservasi
    public function create()
    {
        $customers = Customer::orderBy('nama')->get();

        $fields = $this->fields();

        $equipments = $this->equipmentOptions();

        $held = [];

        return view(
            'admin.reservations.create',
            compact(
                'customers',
                'fields',
                'equipments',
                'held'
            )
        );
    }

    // STORE: Menyimpan reservasi offline
    public function store(Request $request)
    {
        $data = $this->validated($request);

        $items = $this->stock->normalize(
            $data['equipment'] ?? null
        );

        unset($data['equipment']);

        DB::transaction(function () use ($data, $items) {

            // Mengunci lapangan sebelum memeriksa jadwal
            $field = Field::query()
                ->lockForUpdate()
                ->findOrFail($data['field_id']);

            $this->schedule->validateHours(
                $data['jam_mulai'],
                $data['jam_selesai']
            );

            $this->schedule->validateStatusTime(
                $data['tanggal'],
                $data['jam_selesai'],
                $data['status']
            );

            // Memeriksa ketersediaan jika reservasi tidak batal
            if ($data['status'] !== 'batal') {
                $this->schedule->assertAvailable(
                    $field,
                    $data['tanggal'],
                    $data['jam_mulai'],
                    $data['jam_selesai'],
                    null,
                    true
                );
            }

            if (
                $data['status'] === 'batal' &&
                $items !== []
            ) {
                throw ValidationException::withMessages([
                    'equipment' =>
                    'Reservasi batal tidak dapat menyewa peralatan.',
                ]);
            }

            // Menghitung biaya lapangan
            $fieldCost = $this->totalBiaya(
                (float) $field->tarif_per_jam,
                $data['jam_mulai'],
                $data['jam_selesai']
            );

            $this->validateTotal($fieldCost);

            $data['sumber'] = 'offline';

            $data['total_biaya'] = $fieldCost;

            $reservation = Reservation::create($data);

            // Mencatat peralatan yang dipesan
            if ($data['status'] !== 'batal') {

                $equipmentCost = $this->stock->reserve(
                    $reservation,
                    $items
                );

                $total = round(
                    $fieldCost + $equipmentCost,
                    2
                );

                $this->validateTotal($total);

                $reservation->update([
                    'total_biaya' => $total,
                ]);
            }
        }, 3);

        return redirect()
            ->route('admin.reservations.index')
            ->with(
                'success',
                'Reservasi berhasil ditambahkan!'
            );
    }

    // EDIT: Menampilkan form perubahan reservasi
    public function edit(Reservation $reservation)
    {
        if (
            $reservation->sumber !== 'offline' ||
            $reservation->status !== 'dipesan'
        ) {
            return redirect()
                ->route('admin.reservations.index')
                ->with(
                    'error',
                    'Reservasi tidak dapat diperbarui.'
                );
        }

        $customers = Customer::orderBy('nama')->get();

        $fields = $this->fields($reservation);

        $equipments = $this->equipmentOptions(
            $reservation
        );

        $held = $this->stock->quantities(
            $reservation
        );

        return view(
            'admin.reservations.edit',
            compact(
                'reservation',
                'customers',
                'fields',
                'equipments',
                'held'
            )
        );
    }

    // UPDATE: Memperbarui reservasi yang masih aktif
    public function update(
        Request $request,
        Reservation $reservation
    ) {

        $data = $this->validated($request);

        $items = $this->stock->normalize(
            $data['equipment'] ?? null
        );

        unset($data['equipment']);

        DB::transaction(function () use (
            $data,
            $reservation,
            $items
        ) {

            // Mengunci reservasi selama proses perubahan
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            $this->assertEditable($reservation);

            // Mengunci lapangan yang akan digunakan
            $field = Field::query()
                ->lockForUpdate()
                ->findOrFail($data['field_id']);

            $fieldChanged =
                (int) $reservation->field_id
                !== (int) $data['field_id'];

            // Memeriksa perubahan jadwal
            $scheduleChanged =
                $fieldChanged ||
                $reservation->tanggal->format('Y-m-d')
                !== $data['tanggal'] ||
                substr($reservation->jam_mulai, 0, 5)
                !== $data['jam_mulai'] ||
                substr($reservation->jam_selesai, 0, 5)
                !== $data['jam_selesai'];

            $oldItems = $this->stock->quantities(
                $reservation
            );

            ksort($oldItems);

            // Mempertahankan riwayat ketika reservasi diakhiri
            if ($data['status'] !== 'dipesan') {

                if (
                    $scheduleChanged ||
                    (int) $reservation->customer_id
                    !== (int) $data['customer_id'] ||
                    $oldItems !== $items
                ) {
                    throw ValidationException::withMessages([
                        'status' =>
                        'Simpan perubahan data terlebih dahulu sebelum menyelesaikan atau membatalkan reservasi.',
                    ]);
                }

                $this->schedule->validateStatusTime(
                    $data['tanggal'],
                    $data['jam_selesai'],
                    $data['status']
                );

                $reservation->update([
                    'status' => $data['status'],
                ]);

                // Membebaskan penggunaan peralatan
                $this->stock->release($reservation);

                return;
            }

            // Memvalidasi waktu dan jadwal yang baru
            $this->schedule->validateStatusTime(
                $data['tanggal'],
                $data['jam_selesai'],
                $data['status']
            );

            $this->schedule->assertAvailable(
                $field,
                $data['tanggal'],
                $data['jam_mulai'],
                $data['jam_selesai'],
                $reservation->id,
                true,
                !$scheduleChanged
            );

            // Menggunakan tarif lama jika lapangan tidak berubah
            $rate = $fieldChanged
                ? (float) $field->tarif_per_jam
                : $this->historicalRate($reservation);

            $fieldCost = $this->totalBiaya(
                $rate,
                $data['jam_mulai'],
                $data['jam_selesai']
            );

            // Menyimpan jadwal sebelum memvalidasi peralatan
            $reservation->update($data);

            $equipmentCost = $this->stock->replace(
                $reservation,
                $items
            );

            $total = round(
                $fieldCost + $equipmentCost,
                2
            );

            $this->validateTotal($total);

            $reservation->update([
                'total_biaya' => $total,
            ]);
        }, 3);

        return redirect()
            ->route('admin.reservations.index')
            ->with(
                'success',
                'Reservasi berhasil diperbarui!'
            );
    }

    // DELETE: Menghapus reservasi offline
    public function destroy(Reservation $reservation)
    {
        $deleted = DB::transaction(
            function () use ($reservation) {

                $reservation = Reservation::query()
                    ->lockForUpdate()
                    ->findOrFail($reservation->id);

                // Reservasi online harus dikelola melalui alur pembayaran
                if ($reservation->sumber !== 'offline') {
                    return false;
                }

                $this->stock->release($reservation);

                $reservation->delete();

                return true;
            },
            3
        );

        if (!$deleted) {
            return back()->with(
                'error',
                'Reservasi online tidak dapat dihapus secara langsung.'
            );
        }

        return redirect()
            ->route('admin.reservations.index')
            ->with(
                'success',
                'Reservasi berhasil dihapus!'
            );
    }
}
