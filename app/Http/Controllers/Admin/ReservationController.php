<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Reservation;
use App\Models\Field;
use App\Models\Equipment;
use App\Services\EquipmentStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    // Menggunakan service untuk mengelola peralatan reservasi
    public function __construct(
        private EquipmentStockService $stock
    ) {}

    // Mengambil daftar lapangan beserta tarifnya
    private function fields()
    {
        return DB::table('fields')
            ->select([
                'id',
                'status',
                'nama as display_name',
                'tarif_per_jam as hourly_rate',
            ])
            ->orderBy('nama')
            ->get();
    }

    // Mengambil daftar peralatan yang dapat dipilih
    private function equipmentOptions(
        ?Reservation $reservation = null
    ) {

        $equipments = Equipment::orderBy('nama')->get();

        if ($reservation) {

            $rates = $this->stock->rates($reservation);

            // Menampilkan tarif peralatan sesuai riwayat reservasi
            foreach ($equipments as $equipment) {
                if (isset($rates[$equipment->id])) {
                    $equipment->tarif =
                        $rates[$equipment->id];
                }
            }
        }

        return $equipments;
    }

    // Memvalidasi data yang dikirim melalui form reservasi
    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_id' => [
                'required',
                'exists:customers,id',
            ],

            'field_id' => [
                'required',
                'integer',
                'exists:fields,id',
            ],

            'tanggal' => 'required|date_format:Y-m-d',

            'jam_mulai' => 'required|date_format:H:i',

            'jam_selesai' => [
                'required',
                'date_format:H:i',
                'after:jam_mulai',
            ],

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

    // Menghitung biaya lapangan berdasarkan durasi dan tarif
    private function totalBiaya(
        Field $field,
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

        $durationHours =
            ($endMinutes - $startMinutes) / 60;

        return round(
            (float) $field->tarif_per_jam
                * $durationHours,
            2
        );
    }

    // Memeriksa bentrok jadwal pada lapangan yang sama
    private function validateNoConflict(
        array $data,
        ?int $ignoreId = null
    ): void {

        $conflict = Reservation::query()
            ->where('field_id', $data['field_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->whereIn(
                'status',
                config('fields.blocking_statuses')
            )
            ->where(
                'jam_mulai',
                '<',
                $data['jam_selesai']
            )
            ->where(
                'jam_selesai',
                '>',
                $data['jam_mulai']
            )
            ->when($ignoreId, function ($query) use ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            })
            ->lockForUpdate()
            ->first(['id']);

        if ($conflict) {
            throw ValidationException::withMessages([
                'jam_mulai' =>
                'Jadwal bentrok! Lapangan sudah dipesan pada jam tersebut.',
            ]);
        }
    }

    // Memeriksa apakah jadwal sesuai dengan jam operasional
    private function validateOperatingHours(
        array $data
    ): void {

        $opening = sprintf(
            '%02d:00',
            config('fields.opening_hour')
        );

        $closing = sprintf(
            '%02d:00',
            config('fields.closing_hour')
        );

        if (
            $data['jam_mulai'] < $opening ||
            $data['jam_selesai'] > $closing
        ) {
            throw ValidationException::withMessages([
                'jam_mulai' =>
                "Reservasi harus berada pada jam {$opening} - {$closing}.",
            ]);
        }

        // Memastikan jadwal menggunakan kelipatan satu jam
        if (
            substr($data['jam_mulai'], 3, 2) !== '00' ||
            substr($data['jam_selesai'], 3, 2) !== '00'
        ) {
            throw ValidationException::withMessages([
                'jam_mulai' =>
                'Jadwal reservasi harus menggunakan kelipatan satu jam.',
            ]);
        }
    }

    // READ: Menampilkan daftar reservasi
    public function index(Request $request)
    {
        $query = Reservation::with('customer')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai');

        // Mencari reservasi berdasarkan identitas pelanggan
        if ($request->filled('search')) {

            $search = $request->input('search');

            $query->whereHas(
                'customer',
                function ($query) use ($search) {
                    $query
                        ->where(
                            'nama',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'no_hp',
                            'like',
                            "%{$search}%"
                        );
                }
            );
        }

        // Menyaring reservasi berdasarkan tanggal
        if ($request->filled('tanggal')) {
            $query->whereDate(
                'tanggal',
                $request->tanggal
            );
        }

        // Menyaring reservasi berdasarkan status
        if (in_array($request->status, [
            'dipesan',
            'selesai',
            'batal',
        ], true)) {
            $query->where(
                'status',
                $request->status
            );
        }

        $reservations = $query
            ->paginate(10)
            ->withQueryString();

        // Mengambil nama lapangan untuk ditampilkan pada tabel
        $fieldNames = Field::pluck('nama', 'id');

        return view(
            'admin.reservations.index',
            compact(
                'reservations',
                'fieldNames'
            )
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

    // STORE: Menyimpan reservasi baru
    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Memisahkan pilihan peralatan dari data reservasi
        $items = $this->stock->normalize(
            $data['equipment'] ?? null
        );

        unset($data['equipment']);

        DB::transaction(function () use ($data, $items) {

            // Mengunci lapangan selama proses penyimpanan
            $field = Field::query()
                ->lockForUpdate()
                ->findOrFail($data['field_id']);

            if ($data['status'] !== 'batal') {

                // Memastikan lapangan masih aktif
                if ($field->status !== 'aktif') {
                    throw ValidationException::withMessages([
                        'field_id' =>
                        'Lapangan sedang tidak aktif.',
                    ]);
                }

                $this->validateOperatingHours($data);

                $this->validateNoConflict($data);
            }

            // Reservasi yang dibuat admin berasal dari pemesanan offline
            $data['sumber'] = 'offline';

            // Menghitung biaya penyewaan lapangan
            $data['total_biaya'] = $this->totalBiaya(
                $field,
                $data['jam_mulai'],
                $data['jam_selesai']
            );

            $reservation = Reservation::create($data);

            // Menyimpan peralatan jika reservasi tidak dibatalkan
            if ($data['status'] !== 'batal') {

                $equipmentCost = $this->stock->reserve(
                    $reservation,
                    $items
                );

                $reservation->update([
                    'total_biaya' =>
                    $data['total_biaya'] + $equipmentCost,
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

    // EDIT: Menampilkan data reservasi yang akan diperbarui
    public function edit(Reservation $reservation)
    {
        $customers = Customer::orderBy('nama')->get();

        $fields = $this->fields();

        $equipments = $this->equipmentOptions(
            $reservation
        );

        // Mengambil kembali pilihan peralatan sebelumnya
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

    // UPDATE: Memperbarui data reservasi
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

            // Mengambil dan mengunci data reservasi terbaru
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            // Mengunci lapangan yang digunakan pada jadwal baru
            $field = Field::query()
                ->lockForUpdate()
                ->findOrFail($data['field_id']);

            // Memeriksa perubahan lapangan, tanggal, atau jam
            $scheduleChanged =
                (int) $reservation->field_id
                !== (int) $data['field_id'] ||

                $reservation->tanggal->format('Y-m-d')
                !== $data['tanggal'] ||

                substr($reservation->jam_mulai, 0, 5)
                !== $data['jam_mulai'] ||

                substr($reservation->jam_selesai, 0, 5)
                !== $data['jam_selesai'];

            if ($data['status'] !== 'batal') {

                // Mencegah penggunaan lapangan nonaktif pada jadwal baru
                if (
                    $field->status !== 'aktif' &&
                    (
                        $scheduleChanged ||
                        (
                            $data['status'] === 'dipesan' &&
                            $reservation->status !== 'dipesan'
                        )
                    )
                ) {
                    throw ValidationException::withMessages([
                        'field_id' =>
                        'Lapangan sedang tidak aktif.',
                    ]);
                }

                if (
                    $scheduleChanged ||
                    $reservation->status === 'batal'
                ) {
                    $this->validateOperatingHours($data);
                }

                $this->validateNoConflict(
                    $data,
                    $reservation->id
                );
            }

            // Mengambil biaya peralatan yang tercatat sebelumnya
            $oldEquipmentCost = $this->stock->subtotal(
                $reservation
            );

            // Mempertahankan biaya lapangan jika jadwal tidak berubah
            $fieldCost = $scheduleChanged
                ? $this->totalBiaya(
                    $field,
                    $data['jam_mulai'],
                    $data['jam_selesai']
                )
                : (float) $reservation->total_biaya
                - $oldEquipmentCost;

            // Menyimpan jadwal baru sebelum memeriksa peralatan
            $reservation->update($data);

            if (in_array($data['status'], [
                'batal',
                'selesai',
            ], true)) {

                // Membebaskan peralatan dan mempertahankan riwayat biaya
                $this->stock->release($reservation);

                $equipmentCost = $oldEquipmentCost;
            } else {

                // Memeriksa ulang ketersediaan pada jadwal yang diperbarui
                $equipmentCost = $this->stock->replace(
                    $reservation,
                    $items
                );
            }

            // Menyimpan total biaya lapangan dan peralatan
            $reservation->update([
                'total_biaya' => round(
                    $fieldCost + $equipmentCost,
                    2
                ),
            ]);
        }, 3);

        return redirect()
            ->route('admin.reservations.index')
            ->with(
                'success',
                'Reservasi berhasil diperbarui!'
            );
    }

    // DELETE: Menghapus reservasi
    public function destroy(Reservation $reservation)
    {
        DB::transaction(function () use ($reservation) {

            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            // Membebaskan peralatan sebelum menghapus reservasi
            $this->stock->release($reservation);

            $reservation->delete();
        }, 3);

        return redirect()
            ->route('admin.reservations.index')
            ->with(
                'success',
                'Reservasi berhasil dihapus!'
            );
    }
}
