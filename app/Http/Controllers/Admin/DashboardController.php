<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Field;
use App\Models\Reservation;
use Carbon\CarbonImmutable;

class DashboardController extends Controller
{
    public function index()
    {
        $today = CarbonImmutable::now(config('fields.timezone'));

        // Reservasi hari ini (termasuk yang batal, supaya tetap terlihat di tabel)
        $reservations = Reservation::with(['customer', 'field'])
            ->whereDate('tanggal', $today->toDateString())
            ->orderBy('jam_mulai')
            ->get();

        $active = $reservations->where('status', '!=', 'batal');

        // Modul pembayaran belum ada, jadi pendapatan dihitung dari total biaya reservasi
        $monthRevenue = Reservation::where('status', '!=', 'batal')
            ->whereDate('tanggal', '>=', $today->startOfMonth()->toDateString())
            ->whereDate('tanggal', '<=', $today->endOfMonth()->toDateString())
            ->sum('total_biaya');

        return view('admin.dashboard.index', [
            'today' => $today,
            'reservations' => $reservations,
            'activeCount' => $active->count(),
            'todayRevenue' => $active->sum('total_biaya'),
            'monthRevenue' => $monthRevenue,
            'usedFields' => $active->pluck('field_id')->unique()->count(),
            'totalFields' => Field::active()->count(),
            'lowStock' => Equipment::lowStock()->orderBy('stok')->orderBy('nama')->get(),
        ]);
    }
}
