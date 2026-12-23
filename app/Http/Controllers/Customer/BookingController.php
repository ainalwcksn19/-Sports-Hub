<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Field;
use App\Models\Reservation;
use App\Services\EquipmentStockService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    // Riwayat reservasi milik pelanggan yang login
    public function index()
    {
        $reservations = Reservation::with(['field', 'equipments'])
            ->where('customer_id', $this->customer()->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->paginate(10);

        return view('customer.reservations.index', compact('reservations'));
    }

    // Form booking + pilih peralatan
    public function create(Request $request, Field $field)
    {
        abort_unless($field->status === 'aktif', 404);

        return view('customer.reservations.create', [
            'field' => $field,
            'equipments' => Equipment::orderBy('nama')->get(),
            'tanggal' => old('tanggal', $request->query('tanggal')),
            'jamMulai' => old('jam_mulai', $request->query('jam_mulai')),
            'jamSelesai' => old('jam_selesai', $request->query('jam_selesai')),
        ]);
    }

    public function store(Request $request, Field $field, EquipmentStockService $stock)
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'equipment' => 'nullable|array',
            'equipment.*' => 'nullable|integer|min:0|max:1000',
        ]);

        $customer = $this->customer();
        $this->validateSchedule($data);

        DB::transaction(function () use ($data, $field, $customer, $stock) {
            // Kunci lapangan supaya dua orang tidak bisa memesan jam yang sama
            $locked = Field::query()->lockForUpdate()->findOrFail($field->id);

            if ($locked->status !== 'aktif') {
                throw ValidationException::withMessages(['jadwal' => 'Lapangan sedang tidak aktif.']);
            }

            $conflict = Reservation::where('field_id', $locked->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->whereIn('status', config('fields.blocking_statuses'))
                ->where('jam_mulai', '<', $data['jam_selesai'])
                ->where('jam_selesai', '>', $data['jam_mulai'])
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages(['jadwal' => 'Jadwal sudah dipesan. Pilih jam lain.']);
            }

            $hours = (int) substr($data['jam_selesai'], 0, 2) - (int) substr($data['jam_mulai'], 0, 2);
            $fieldCost = $hours * (float) $locked->tarif_per_jam;

            $reservation = Reservation::create([
                'customer_id' => $customer->id,
                'field_id' => $locked->id,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'total_biaya' => $fieldCost,
                'status' => 'dipesan',
            ]);

            $equipmentCost = $stock->reserve($reservation, $data['equipment'] ?? []);
            $reservation->update(['total_biaya' => $fieldCost + $equipmentCost]);
        });

        return redirect()->route('reservations.index')->with('success', 'Booking berhasil disimpan.');
    }

    private function customer()
    {
        $customer = Auth::user()->customer;
        abort_unless($customer, 403, 'Data pelanggan belum tersedia untuk akun ini.');

        return $customer;
    }

    // Jam operasional, jam bulat, dan belum lewat
    private function validateSchedule(array $data): void
    {
        $open = sprintf('%02d:00', config('fields.opening_hour'));
        $close = sprintf('%02d:00', config('fields.closing_hour'));
        $zone = config('fields.timezone');

        $valid = $data['jam_mulai'] >= $open
            && $data['jam_selesai'] <= $close
            && substr($data['jam_mulai'], 3) === '00'
            && substr($data['jam_selesai'], 3) === '00'
            && CarbonImmutable::parse("{$data['tanggal']} {$data['jam_mulai']}", $zone)->gt(CarbonImmutable::now($zone));

        if (! $valid) {
            throw ValidationException::withMessages([
                'jadwal' => "Pilih jam bulat antara {$open} dan {$close} yang belum lewat.",
            ]);
        }
    }
}
