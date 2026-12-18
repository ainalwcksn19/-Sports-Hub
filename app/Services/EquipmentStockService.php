<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola stok peralatan yang disewa pada sebuah reservasi.
 *
 * Aturan:
 * - Stok berkurang saat peralatan dipesan (reserve).
 * - Stok kembali saat reservasi batal atau kedaluwarsa (release).
 * - Pengembalian dicatat di kolom dikembalikan_pada, sehingga
 *   release yang dipanggil berulang kali tidak menambah stok dua kali.
 */
class EquipmentStockService
{
    /**
     * Merapikan input form menjadi [equipment_id => jumlah].
     * Jumlah nol atau negatif dibuang.
     */
    public function normalize(?array $input): array
    {
        $items = [];

        foreach ($input ?? [] as $equipmentId => $quantity) {
            $equipmentId = (int) $equipmentId;
            $quantity = (int) $quantity;

            if ($equipmentId > 0 && $quantity > 0) {
                $items[$equipmentId] = ($items[$equipmentId] ?? 0) + $quantity;
            }
        }

        ksort($items);

        return $items;
    }

    /**
     * Mengurangi stok dan mencatat peralatan pada reservasi.
     *
     * @param  array<int,int>  $items  [equipment_id => jumlah]
     * @return float Subtotal biaya peralatan
     */
    public function reserve(Reservation $reservation, array $items): float
    {
        $items = $this->normalize($items);

        if ($items === []) {
            return 0.0;
        }

        return DB::transaction(function () use ($reservation, $items) {

            // Kunci baris peralatan agar dua booking bersamaan tidak
            // sama-sama lolos ketika stok tinggal sedikit.
            $equipments = Equipment::query()
                ->whereIn('id', array_keys($items))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Periksa semua item dulu sebelum mengubah apa pun
            $errors = [];

            foreach ($items as $equipmentId => $quantity) {
                $equipment = $equipments->get($equipmentId);

                if (! $equipment) {
                    $errors["equipment.{$equipmentId}"] = 'Peralatan tidak ditemukan.';
                } elseif ($equipment->kondisi === 'rusak_berat') {
                    $errors["equipment.{$equipmentId}"] = "{$equipment->nama} tidak dapat disewa karena rusak berat.";
                } elseif ($quantity > $equipment->stok) {
                    $errors["equipment.{$equipmentId}"] = "Stok {$equipment->nama} tidak cukup (tersisa {$equipment->stok}).";
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            // Semua aman: kurangi stok dan catat pemakaian
            $subtotal = 0.0;
            $now = now();

            foreach ($items as $equipmentId => $quantity) {
                $equipment = $equipments->get($equipmentId);

                $equipment->decrement('stok', $quantity);

                DB::table('equipment_reservation')->insert([
                    'reservation_id' => $reservation->id,
                    'equipment_id' => $equipmentId,
                    'jumlah' => $quantity,
                    'tarif' => $equipment->tarif,
                    'dikembalikan_pada' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $subtotal += (float) $equipment->tarif * $quantity;
            }

            return round($subtotal, 2);
        });
    }

    /**
     * Mengembalikan stok peralatan reservasi yang belum dikembalikan.
     * Aman dipanggil berulang kali.
     *
     * @return int Jumlah baris peralatan yang dikembalikan
     */
    public function release(Reservation $reservation): int
    {
        return DB::transaction(function () use ($reservation) {

            // Hanya baris yang belum dikembalikan
            $rows = DB::table('equipment_reservation')
                ->where('reservation_id', $reservation->id)
                ->whereNull('dikembalikan_pada')
                ->orderBy('equipment_id')
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                return 0;
            }

            $equipments = Equipment::query()
                ->whereIn('id', $rows->pluck('equipment_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($rows as $row) {
                $equipments->get($row->equipment_id)?->increment('stok', $row->jumlah);
            }

            // Tandai sudah dikembalikan
            DB::table('equipment_reservation')
                ->whereIn('id', $rows->pluck('id'))
                ->update([
                    'dikembalikan_pada' => now(),
                    'updated_at' => now(),
                ]);

            return $rows->count();
        });
    }

    /**
     * Mengganti seluruh peralatan reservasi dengan daftar baru.
     * Stok lama dikembalikan dulu, lalu stok baru dikurangi.
     *
     * @return float Subtotal biaya peralatan yang baru
     */
    public function replace(Reservation $reservation, array $items): float
    {
        return DB::transaction(function () use ($reservation, $items) {
            $this->release($reservation);

            DB::table('equipment_reservation')
                ->where('reservation_id', $reservation->id)
                ->delete();

            return $this->reserve($reservation, $items);
        });
    }

    /**
     * Peralatan yang saat ini masih ditahan reservasi: [equipment_id => jumlah].
     */
    public function heldQuantities(?Reservation $reservation): array
    {
        if (! $reservation?->exists) {
            return [];
        }

        return DB::table('equipment_reservation')
            ->where('reservation_id', $reservation->id)
            ->whereNull('dikembalikan_pada')
            ->pluck('jumlah', 'equipment_id')
            ->map(fn ($quantity) => (int) $quantity)
            ->all();
    }

    /**
     * Total biaya peralatan yang tercatat pada reservasi.
     */
    public function subtotal(Reservation $reservation): float
    {
        return round((float) DB::table('equipment_reservation')
            ->where('reservation_id', $reservation->id)
            ->selectRaw('COALESCE(SUM(jumlah * tarif), 0) as total')
            ->value('total'), 2);
    }
}