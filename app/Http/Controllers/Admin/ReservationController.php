<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Reservation;
use App\Models\Field;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Equipment;
use App\Services\EquipmentStockService;

class ReservationController extends Controller
{
        // Service stok disuntikkan otomatis oleh Laravel
    public function __construct(private EquipmentStockService $stock)
    {
    }

    // Daftar peralatan untuk komponen pilih peralatan
    private function equipmentOptions()
    {
        return Equipment::orderBy('nama')->get();
    }

    // Aturan validasi input peralatan: equipment[ID] = jumlah
    private function equipmentRules(): array
    {
        return [
            'equipment' => 'nullable|array',
            'equipment.*' => 'nullable|integer|min:0|max:1000',
        ];
    }
    // Menyesuaikan nama kolom tabel fields milik Anggota 2

    private function fieldConfig(): array
    {
        if (!Schema::hasTable('fields')) {
            throw ValidationException::withMessages([
                'field_id' => 'Tabel lapangan belum tersedia. Hubungi Anggota 2.'
            ]);
        }

        $columns = Schema::getColumnListing('fields');

        $name = collect([
            'nama',
            'nama_lapangan',
            'name'
        ])->first(fn($column) => in_array($column, $columns));

        $price = collect([
            'harga_per_jam',
            'tarif_per_jam',
            'harga',
            'price_per_hour'
        ])->first(fn($column) => in_array($column, $columns));

        if (!$name || !$price) {
            throw ValidationException::withMessages([
                'field_id' => 'Kolom nama atau harga lapangan tidak ditemukan.'
            ]);
        }

        return [$name, $price];
    }

    // Mengambil semua data lapangan
    private function fields()
    {
        [$name, $price] = $this->fieldConfig();

        return DB::table('fields')
            ->orderBy($name)
            ->get()
            ->map(function ($field) use ($name, $price) {
                $field->display_name = $field->{$name};
                $field->hourly_rate = (float) $field->{$price};

                return $field;
            });
    }

    // Mengambil harga lapangan per jam
    private function hourlyRate(int $fieldId): float
    {
        [$name, $price] = $this->fieldConfig();

        $field = DB::table('fields')
            ->where('id', $fieldId)
            ->first();

        if (!$field) {
            throw ValidationException::withMessages([
                'field_id' => 'Lapangan tidak ditemukan.'
            ]);
        }

        return (float) $field->{$price};
    }

    // Menghitung biaya otomatis
    private function totalBiaya(
        int $fieldId,
        string $start,
        string $end
    ): float {
        $startMinutes = strtotime($start) / 60;
        $endMinutes = strtotime($end) / 60;

        $durationHours = ($endMinutes - $startMinutes) / 60;

        return round(
            $this->hourlyRate($fieldId) * $durationHours,
            2
        );
    }

    // Memeriksa jadwal yang bentrok
    private function validateNoConflict(
        array $data,
        ?int $ignoreId = null
    ): void {
        $conflict = Reservation::query()
            ->where('field_id', $data['field_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->whereIn('status', config('fields.blocking_statuses'))
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->when($ignoreId, function ($query) use ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            })
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Jadwal bentrok! Lapangan sudah dipesan pada jam tersebut.'
            ]);
        }
    }

    // READ: Menampilkan semua reservasi
    public function index(Request $request)
    {
        $query = Reservation::with('customer')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai');

        // Pencarian pelanggan
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        // Filter tanggal
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        // Filter status
        if (in_array($request->status, [
            'dipesan',
            'selesai',
            'batal'
        ])) {
            $query->where('status', $request->status);
        }

        $reservations = $query->paginate(10)->withQueryString();

        $fieldNames = collect();

        if (Schema::hasTable('fields')) {
            [$nameColumn] = $this->fieldConfig();

            $fieldNames = DB::table('fields')
                ->pluck($nameColumn, 'id');
        }
        return view(
            'admin.reservations.index',
            compact('reservations', 'fieldNames')
        );
    }

    // CREATE: Form tambah reservasi
        public function create()
    {
        $customers = Customer::orderBy('nama')->get();
        $fields = $this->fields();
        $equipments = $this->equipmentOptions();
        $held = [];

        return view(
            'admin.reservations.create',
            compact('customers', 'fields', 'equipments', 'held')
        );
    }

    // STORE: Menyimpan reservasi
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'field_id' => 'required|integer|exists:fields,id',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'status' => ['required', Rule::in(['dipesan', 'selesai', 'batal'])],
        ] + $this->equipmentRules());

        // Pisahkan peralatan dari data reservasi
        $items = $this->stock->normalize($data['equipment'] ?? null);
        unset($data['equipment']);

                DB::transaction(function () use ($data, $items) {

            // Mengunci lapangan selama proses reservasi
            $field = Field::query()
                ->lockForUpdate()
                ->findOrFail($data['field_id']);

            if ($data['status'] !== 'batal') {

                // Memastikan lapangan masih aktif
                if ($field->status !== 'aktif') {
                    throw ValidationException::withMessages([
                        'field_id' => 'Lapangan sedang tidak aktif.',
                    ]);
                }

                // Memeriksa jam operasional
                $this->validateOperatingHours($data);

                // Memeriksa bentrok jadwal
                $this->validateNoConflict($data);
            }

            // Menghitung biaya berdasarkan tarif lapangan
            $data['total_biaya'] = $this->totalBiaya(
                $data['field_id'],
                $data['jam_mulai'],
                $data['jam_selesai']
            );

            $reservation = Reservation::create($data);

            // Reservasi batal tidak menahan stok
            if ($data['status'] !== 'batal' && $items !== []) {
                $equipmentCost = $this->stock->reserve($reservation, $items);

                $reservation->update([
                    'total_biaya' => $data['total_biaya'] + $equipmentCost,
                ]);
            }
        });

        return redirect()
            ->route('admin.reservations.index')
            ->with('success', 'Reservasi berhasil ditambahkan!');
    }

    // EDIT: Form ubah reservasi
        public function edit(Reservation $reservation)
    {
        $customers = Customer::orderBy('nama')->get();
        $fields = $this->fields();
        $equipments = $this->equipmentOptions();
        // Peralatan yang sedang ditahan reservasi ini
        $held = $this->stock->heldQuantities($reservation);

        return view(
            'admin.reservations.edit',
            compact('reservation', 'customers', 'fields', 'equipments', 'held')
        );
    }

    // UPDATE: Memperbarui reservasi
    public function update(Reservation $reservation, Request $request)
    {
                $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'field_id' => 'required|integer|exists:fields,id',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',

            'status' => [
                'required',
                Rule::in([
                    'dipesan',
                    'selesai',
                    'batal',
                ]),
            ],
        ] + $this->equipmentRules());

        // Pisahkan peralatan dari data reservasi
        $items = $this->stock->normalize($data['equipment'] ?? null);
        unset($data['equipment']);

                DB::transaction(function () use ($data, $reservation, $items) {

            // Mengunci lapangan yang digunakan
            $field = Field::query()
                ->lockForUpdate()
                ->findOrFail($data['field_id']);

            // Memeriksa apakah jadwal mengalami perubahan
            $scheduleChanged =
                (int) $reservation->field_id !== (int) $data['field_id'] ||
                $reservation->tanggal->format('Y-m-d') !== $data['tanggal'] ||
                substr($reservation->jam_mulai, 0, 5) !== $data['jam_mulai'] ||
                substr($reservation->jam_selesai, 0, 5) !== $data['jam_selesai'];

            if ($data['status'] !== 'batal') {

                // Mencegah pemindahan jadwal ke lapangan nonaktif
                if (
                    $field->status !== 'aktif' &&
                    (
                        $scheduleChanged ||
                        $reservation->status === 'batal'
                    )
                ) {
                    throw ValidationException::withMessages([
                        'field_id' => 'Lapangan sedang tidak aktif.',
                    ]);
                }

                if ($scheduleChanged) {
                    $this->validateOperatingHours($data);
                }

                // Memeriksa bentrok tanpa menghitung reservasi sendiri
                $this->validateNoConflict(
                    $data,
                    $reservation->id
                );
            }

            // Menghitung ulang biaya jika jadwal berubah
            // Biaya peralatan yang tercatat sebelum perubahan ini
            $oldEquipmentCost = $this->stock->subtotal($reservation);

            // Biaya lapangan: hitung ulang kalau jadwal berubah, kalau tidak ambil dari total lama
            $fieldCost = $scheduleChanged
                ? $this->totalBiaya($data['field_id'], $data['jam_mulai'], $data['jam_selesai'])
                : (float) $reservation->total_biaya - $oldEquipmentCost;

            if ($data['status'] === 'batal') {
                // Dibatalkan: kembalikan stok (aman dipanggil berulang)
                $this->stock->release($reservation);
                $equipmentCost = $oldEquipmentCost;
            } else {
                // Aktif: ganti peralatan lama dengan pilihan terbaru
                $equipmentCost = $this->stock->replace($reservation, $items);
            }

            $data['total_biaya'] = round($fieldCost + $equipmentCost, 2);

            $reservation->update($data);
        });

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
            // Kembalikan stok dulu, baru hapus reservasinya
            $this->stock->release($reservation);
            $reservation->delete();
        });

        return redirect()
            ->route('admin.reservations.index')
            ->with('success', 'Reservasi berhasil dihapus!');
    }

    private function validateOperatingHours(array $data): void
    {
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
                'jam_mulai' => "Reservasi harus berada dalam jam operasional {$opening} - {$closing}.",
            ]);
        }

        // Jadwal menggunakan kelipatan satu jam
        if (
            substr($data['jam_mulai'], 3, 2) !== '00' ||
            substr($data['jam_selesai'], 3, 2) !== '00'
        ) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Jadwal reservasi harus menggunakan kelipatan satu jam.',
            ]);
        }
    }
}
