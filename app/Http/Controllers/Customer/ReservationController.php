<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Field;
use App\Models\Reservation;
use App\Services\EquipmentStockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    // Daftar reservasi milik pelanggan yang login
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:dipesan,selesai,batal',
        ]);

        $customer = $request->user()->customer;
        abort_unless($customer, 403, 'Data pelanggan tidak ditemukan.');

        $reservations = Reservation::with('field')
            ->where('customer_id', $customer->id)
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->whereHas('field', fn ($fieldQuery) =>
                    $fieldQuery->where('nama', 'like', "%{$search}%")
                );
            })
            ->when($filters['status'] ?? null, fn ($query, $status) =>
                $query->where('status', $status)
            )
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->get();

        return view('customer.reservations.index', compact('reservations', 'filters'));
    }

    // Form booking
    public function create(Request $request, Field $field)
    {
        abort_unless($field->status === 'aktif', 404);

        $today = Carbon::now(config('fields.timezone'))->toDateString();

        return view('customer.reservations.create', [
            'field' => $field,
            'today' => $today,
            'tanggal' => $request->query('tanggal', $today),
            'jamMulai' => $request->query('jam_mulai', ''),
            'jamSelesai' => $request->query('jam_selesai', ''),
        ]);
    }

    // Simpan reservasi dan sewa peralatan
    public function store(Request $request, Field $field, EquipmentStockService $stock)
    {
        $customer = $request->user()->customer;
        abort_unless($customer, 403, 'Data pelanggan tidak ditemukan.');

        $timezone = config('fields.timezone');
        $today = Carbon::now($timezone)->toDateString();

        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        // Jam yang sudah lewat ditolak
        if (Carbon::parse("{$data['tanggal']} {$data['jam_mulai']}", $timezone)->lte(Carbon::now($timezone))) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Jam tersebut sudah lewat. Pilih jam lain.',
            ]);
        }

        $reservation = DB::transaction(function () use ($field, $customer, $data, $stock) {
            $lockedField = Field::query()->lockForUpdate()->findOrFail($field->id);

            if ($lockedField->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'jadwal' => 'Lapangan sedang tidak aktif.',
                ]);
            }

            $opening = sprintf('%02d:00', config('fields.opening_hour'));
            $closing = sprintf('%02d:00', config('fields.closing_hour'));

            if (
                $data['jam_mulai'] < $opening ||
                $data['jam_selesai'] > $closing ||
                substr($data['jam_mulai'], 3, 2) !== '00' ||
                substr($data['jam_selesai'], 3, 2) !== '00'
            ) {
                throw ValidationException::withMessages([
                    'jam_mulai' => "Pilih jadwal per jam dalam jam operasional {$opening}–{$closing}.",
                ]);
            }

            $conflict = Reservation::query()
                ->where('field_id', $lockedField->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->whereIn('status', config('fields.blocking_statuses'))
                ->where('jam_mulai', '<', $data['jam_selesai'])
                ->where('jam_selesai', '>', $data['jam_mulai'])
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Jadwal tersebut sudah dipesan. Silakan pilih jam lain.',
                ]);
            }

            $start = Carbon::createFromFormat('H:i', $data['jam_mulai']);
            $end = Carbon::createFromFormat('H:i', $data['jam_selesai']);
            $fieldCost = round((float) $lockedField->tarif_per_jam * ($start->diffInMinutes($end) / 60), 2);

            $reservation = Reservation::create([
                'customer_id' => $customer->id,
                'field_id' => $lockedField->id,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'total_biaya' => $fieldCost,
                'status' => 'dipesan',
            ]);

            $equipmentCost = $stock->reserve($reservation, $data['equipment'] ?? []);
            $reservation->update(['total_biaya' => $fieldCost + $equipmentCost]);

            return $reservation;
        });

        return redirect()
            ->route('reservations.index')
            ->with('success', 'Reservasi berhasil dibuat!')
            ->with('bayar_id', $reservation->id);
    }
}