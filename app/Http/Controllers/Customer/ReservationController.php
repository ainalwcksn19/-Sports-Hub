<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Field;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    // Menampilkan daftar reservasi milik pelanggan yang sedang login.
    public function index(Request $request)
    {
        // Memvalidasi filter pencarian dan status reservasi.
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:dipesan,selesai,batal',
        ]);

        // Mengambil data pelanggan berdasarkan akun yang sedang login.
        $customer = $request->user()->customer;

        // Menghentikan proses jika data pelanggan tidak ditemukan.
        abort_unless($customer, 403, 'Data pelanggan tidak ditemukan.');

        // Mengambil reservasi beserta data lapangan.
        $reservations = Reservation::with('field')
            ->where('customer_id', $customer->id)

            // Mencari reservasi berdasarkan nama lapangan.
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->whereHas('field', fn ($fieldQuery) =>
                    $fieldQuery->where('nama', 'like', "%{$search}%")
                );
            })

            // Menyaring reservasi berdasarkan status.
            ->when($filters['status'] ?? null, fn ($query, $status) =>
                $query->where('status', $status)
            )

            // Mengurutkan reservasi berdasarkan tanggal dan jam terbaru.
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->get();

        // Mengirim data reservasi dan filter ke halaman daftar reservasi.
        return view('customer.reservations.index', compact('reservations', 'filters'));
    }

    // Menampilkan halaman formulir pembuatan reservasi.
    public function create(Request $request, Field $field)
    {
        // Memastikan lapangan yang dipilih masih berstatus aktif.
        abort_unless($field->status === 'aktif', 404);

        // Mengambil tanggal hari ini berdasarkan zona waktu aplikasi.
        $today = Carbon::now(config('fields.timezone'))->toDateString();

        // Mengirim data lapangan dan jadwal awal ke halaman formulir.
        return view('customer.reservations.create', [
            'field' => $field,
            'today' => $today,
            'tanggal' => $request->query('tanggal', $today),
            'jamMulai' => $request->query('jam_mulai', ''),
            'jamSelesai' => $request->query('jam_selesai', ''),
        ]);
    }

    // Memproses dan menyimpan reservasi baru ke database.
    public function store(Request $request, Field $field)
    {
        // Mengambil data pelanggan yang sedang login.
        $customer = $request->user()->customer;

        // Memastikan akun memiliki data pelanggan.
        abort_unless($customer, 403, 'Data pelanggan tidak ditemukan.');

        // Mengambil zona waktu dan tanggal hari ini.
        $timezone = config('fields.timezone');
        $today = Carbon::now($timezone)->toDateString();

        // Memvalidasi tanggal dan waktu reservasi yang dimasukkan.
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ]);

        // Menjalankan proses reservasi dalam transaksi database.
        DB::transaction(function () use ($field, $customer, $data) {

            // Mengunci data lapangan agar tidak diproses bersamaan oleh transaksi lain.
            $lockedField = Field::query()
                ->lockForUpdate()
                ->findOrFail($field->id);

            // Memastikan lapangan masih aktif sebelum reservasi dibuat.
            if ($lockedField->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'field_id' => 'Lapangan sedang tidak aktif.',
                ]);
            }

            // Mengambil batas jam operasional lapangan.
            $opening = sprintf('%02d:00', config('fields.opening_hour'));
            $closing = sprintf('%02d:00', config('fields.closing_hour'));

            // Memastikan jadwal sesuai jam operasional dan menggunakan interval satu jam.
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

            // Memeriksa apakah jadwal berbenturan dengan reservasi lain.
            $conflict = Reservation::query()
                ->where('field_id', $lockedField->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->whereIn('status', config('fields.blocking_statuses'))
                ->where('jam_mulai', '<', $data['jam_selesai'])
                ->where('jam_selesai', '>', $data['jam_mulai'])
                ->exists();

            // Menolak reservasi jika jadwal sudah digunakan.
            if ($conflict) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Jadwal tersebut sudah dipesan. Silakan pilih jam lain.',
                ]);
            }

            // Menghitung durasi reservasi dalam satuan jam.
            $start = Carbon::createFromFormat('H:i', $data['jam_mulai']);
            $end = Carbon::createFromFormat('H:i', $data['jam_selesai']);
            $duration = $start->diffInMinutes($end) / 60;

            // Menyimpan reservasi baru ke database.
            Reservation::create([
                'customer_id' => $customer->id,
                'field_id' => $lockedField->id,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],

                // Menghitung total biaya berdasarkan tarif dan durasi pemakaian.
                'total_biaya' => round(
                    (float) $lockedField->tarif_per_jam * $duration,
                    2
                ),

                // Memberikan status awal reservasi sebagai dipesan.
                'status' => 'dipesan',
            ]);
        });

        // Mengarahkan pelanggan kembali ke daftar reservasi dengan pesan sukses.
        return redirect()
            ->route('reservations.index')
            ->with('success', 'Reservasi berhasil dibuat!');
    }
}