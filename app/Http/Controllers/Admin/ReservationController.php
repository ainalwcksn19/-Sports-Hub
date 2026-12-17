<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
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
            ->where('status', '!=', 'batal')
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

        return view(
            'admin.reservations.create',
            compact('customers', 'fields')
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
            'status' => [
                'required',
                Rule::in(['dipesan', 'selesai', 'batal'])
            ],
        ]);

        DB::transaction(function () use ($data) {

            // Mengunci lapangan selama transaksi
            DB::table('fields')
                ->where('id', $data['field_id'])
                ->lockForUpdate()
                ->first();

            if ($data['status'] !== 'batal') {
                $this->validateNoConflict($data);
            }

            $data['total_biaya'] = $this->totalBiaya(
                $data['field_id'],
                $data['jam_mulai'],
                $data['jam_selesai']
            );

            Reservation::create($data);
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

        return view(
            'admin.reservations.edit',
            compact('reservation', 'customers', 'fields')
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
                Rule::in(['dipesan', 'selesai', 'batal'])
            ],
        ]);

        $reservation->update($data);

        return redirect()
            ->route('admin.reservations.index')
            ->with('error', 'Data lapangan belum tersedia.');
    }

    // DELETE: Menghapus reservasi
    public function destroy(Reservation $reservation)
    {
        $reservation->delete();

        return redirect()
            ->route('admin.reservations.index')
            ->with('success', 'Reservasi berhasil dihapus!');
    }
}