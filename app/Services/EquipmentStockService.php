<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipmentStockService
{
    // Mengubah input peralatan menjadi pasangan ID dan jumlah
    public function normalize(?array $input): array
    {
        $items = [];

        foreach ($input ?? [] as $equipmentId => $quantity) {

            $quantity = (int) $quantity;

            // Mengabaikan peralatan yang tidak dipilih
            if ($quantity <= 0) {
                continue;
            }

            // Memastikan ID peralatan valid
            if (
                !ctype_digit((string) $equipmentId) ||
                (int) $equipmentId <= 0
            ) {
                throw ValidationException::withMessages([
                    'equipment' => 'ID peralatan tidak valid.',
                ]);
            }

            $equipmentId = (int) $equipmentId;

            $items[$equipmentId] = $quantity;
        }

        // Mengurutkan ID agar proses penguncian data konsisten
        ksort($items);

        return $items;
    }

    // Menghitung ketersediaan peralatan berdasarkan jadwal
    public function availableFor(
        Equipment $equipment,
        string $date,
        string $start,
        string $end,
        ?int $ignoreReservationId = null,
        bool $lock = false
    ): int {

        // Peralatan rusak berat tidak dapat disewa
        if ($equipment->kondisi === 'rusak_berat') {
            return 0;
        }

        $start = substr($start, 0, 5);
        $end = substr($end, 0, 5);

        if ($start >= $end) {
            return 0;
        }

        // Mengambil pemakaian peralatan pada tanggal yang sama
        $query = DB::table('equipment_reservation as er')
            ->join(
                'reservations as r',
                'r.id',
                '=',
                'er.reservation_id'
            )
            ->where('er.equipment_id', $equipment->id)
            ->whereDate('r.tanggal', $date)
            ->whereNull('er.dikembalikan_pada')
            ->where(function ($query) {

                // Reservasi yang sudah dikonfirmasi
                $query->where('r.status', 'dipesan')

                    // Reservasi yang masih menunggu pembayaran
                    ->orWhere(function ($query) {
                        $query
                            ->where(
                                'r.status',
                                'menunggu_pembayaran'
                            )
                            ->where(function ($query) {
                                $query
                                    ->whereNull(
                                        'r.batas_pembayaran'
                                    )
                                    ->orWhere(
                                        'r.batas_pembayaran',
                                        '>',
                                        now()
                                    );
                            });
                    });
            });

        // Mengabaikan reservasi yang sedang diedit
        if ($ignoreReservationId !== null) {
            $query->where(
                'r.id',
                '!=',
                $ignoreReservationId
            );
        }

        // Mengunci data ketika ketersediaan diperiksa untuk penyimpanan
        if ($lock) {
            $query->lockForUpdate();
        }

        $reservations = $query->get([
            'r.jam_mulai',
            'r.jam_selesai',
            'er.jumlah',
        ]);

        $events = [];

        foreach ($reservations as $reservation) {

            // Membatasi waktu pemakaian pada rentang jadwal yang dipilih
            $from = max(
                $start,
                substr($reservation->jam_mulai, 0, 5)
            );

            $to = min(
                $end,
                substr($reservation->jam_selesai, 0, 5)
            );

            // Mengabaikan jadwal yang tidak bertabrakan
            if ($from >= $to) {
                continue;
            }

            $quantity = (int) $reservation->jumlah;

            // Peralatan mulai digunakan
            $events[$from] = ($events[$from] ?? 0)
                + $quantity;

            // Peralatan selesai digunakan
            $events[$to] = ($events[$to] ?? 0)
                - $quantity;
        }

        // Mengurutkan perubahan penggunaan berdasarkan waktu
        ksort($events, SORT_STRING);

        $used = 0;
        $maximumUsed = 0;

        // Menghitung penggunaan peralatan terbanyak secara bersamaan
        foreach ($events as $change) {
            $used += $change;

            $maximumUsed = max(
                $maximumUsed,
                $used
            );
        }

        // Menghitung stok yang tersedia sepanjang jadwal tersebut
        return max(
            0,
            $equipment->stok - $maximumUsed
        );
    }

    // Menyimpan peralatan yang digunakan pada reservasi
    public function reserve(
        Reservation $reservation,
        array $items,
        array $previousRates = []
    ): float {

        $items = $this->normalize($items);

        if ($items === []) {
            return 0;
        }

        if (!in_array($reservation->status, [
            'dipesan',
            'menunggu_pembayaran',
            'selesai',
        ], true)) {
            throw ValidationException::withMessages([
                'equipment' => 'Status reservasi tidak dapat menerima peralatan.',
            ]);
        }

        return DB::transaction(function () use (
            $reservation,
            $items,
            $previousRates
        ) {

            // Mengunci data peralatan agar tidak dipesan melebihi stok
            $equipments = Equipment::query()
                ->whereIn('id', array_keys($items))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];

            foreach ($items as $equipmentId => $quantity) {

                $equipment = $equipments->get($equipmentId);

                if (!$equipment) {
                    $errors["equipment.{$equipmentId}"] =
                        'Peralatan tidak ditemukan.';

                    continue;
                }

                if ($equipment->kondisi === 'rusak_berat') {
                    $errors["equipment.{$equipmentId}"] =
                        "{$equipment->nama} tidak dapat disewa.";

                    continue;
                }

                // Reservasi selesai hanya mencatat riwayat pemakaian
                $available = $reservation->status === 'selesai'
                    ? $equipment->stok
                    : $this->availableFor(
                        $equipment,
                        $reservation->tanggal->format('Y-m-d'),
                        $reservation->jam_mulai,
                        $reservation->jam_selesai,
                        $reservation->id,
                        true
                    );

                // Memastikan jumlah pemesanan tidak melebihi ketersediaan
                if ($quantity > $available) {
                    $errors["equipment.{$equipmentId}"] =
                        "Stok {$equipment->nama} tidak mencukupi. "
                        . "Tersedia {$available} unit pada jadwal ini.";
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages(
                    $errors
                );
            }

            $subtotal = 0;
            $now = now();

            foreach ($items as $equipmentId => $quantity) {

                $equipment = $equipments->get($equipmentId);

                // Mempertahankan tarif peralatan yang sudah pernah dipesan
                $rate = $previousRates[$equipmentId]
                    ?? $equipment->tarif;

                // Mencatat peralatan tanpa mengurangi stok fisik
                DB::table('equipment_reservation')->insert([
                    'reservation_id' => $reservation->id,
                    'equipment_id' => $equipmentId,
                    'jumlah' => $quantity,
                    'tarif' => $rate,

                    'dikembalikan_pada' =>
                    $reservation->status === 'selesai'
                        ? $now
                        : null,

                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $subtotal += (float) $rate * $quantity;
            }

            return round($subtotal, 2);
        });
    }

    // Membebaskan peralatan dari reservasi yang berakhir
    public function release(Reservation $reservation): int
    {
        return DB::table('equipment_reservation')
            ->where('reservation_id', $reservation->id)
            ->whereNull('dikembalikan_pada')
            ->update([
                'dikembalikan_pada' => now(),
                'updated_at' => now(),
            ]);
    }

    // Mengganti daftar peralatan ketika reservasi diperbarui
    public function replace(
        Reservation $reservation,
        array $items
    ): float {

        return DB::transaction(function () use (
            $reservation,
            $items
        ) {

            // Menyimpan tarif sebelumnya agar biaya tetap konsisten
            $previousRates = $this->rates($reservation);

            // Menghapus daftar peralatan lama
            DB::table('equipment_reservation')
                ->where('reservation_id', $reservation->id)
                ->delete();

            // Memeriksa dan menyimpan pilihan peralatan yang baru
            return $this->reserve(
                $reservation,
                $items,
                $previousRates
            );
        });
    }

    // Mengambil jumlah peralatan yang tercatat pada reservasi
    public function quantities(Reservation $reservation): array
    {
        return DB::table('equipment_reservation')
            ->where('reservation_id', $reservation->id)
            ->pluck('jumlah', 'equipment_id')
            ->map(fn($quantity) => (int) $quantity)
            ->all();
    }

    // Mengambil tarif peralatan saat reservasi dibuat
    public function rates(Reservation $reservation): array
    {
        return DB::table('equipment_reservation')
            ->where('reservation_id', $reservation->id)
            ->pluck('tarif', 'equipment_id')
            ->all();
    }

    // Menghitung total biaya penyewaan peralatan
    public function subtotal(Reservation $reservation): float
    {
        return round(
            (float) DB::table('equipment_reservation')
                ->where('reservation_id', $reservation->id)
                ->selectRaw(
                    'COALESCE(SUM(jumlah * tarif), 0) as total'
                )
                ->value('total'),
            2
        );
    }
}
