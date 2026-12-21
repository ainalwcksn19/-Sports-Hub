<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {

            // Menghitung jumlah peralatan yang belum dikembalikan
            $items = DB::table('equipment_reservation')
                ->whereNull('dikembalikan_pada')
                ->selectRaw('equipment_id, SUM(jumlah) as total')
                ->groupBy('equipment_id')
                ->get();

            // Mengembalikan stok menjadi jumlah fisik peralatan
            foreach ($items as $item) {
                DB::table('equipment')
                    ->where('id', $item->equipment_id)
                    ->increment('stok', (int) $item->total);
            }

            // Menandai peralatan dari reservasi yang sudah berakhir
            DB::table('equipment_reservation')
                ->whereNull('dikembalikan_pada')
                ->whereIn(
                    'reservation_id',
                    DB::table('reservations')
                        ->whereIn('status', [
                            'batal',
                            'selesai',
                            'kedaluwarsa',
                        ])
                        ->select('id')
                )
                ->update([
                    'dikembalikan_pada' => now(),
                    'updated_at' => now(),
                ]);
        });
    }

    public function down(): void
    {
        DB::transaction(function () {

            // Menghitung peralatan yang masih tercatat sedang dipesan
            $items = DB::table('equipment_reservation')
                ->whereNull('dikembalikan_pada')
                ->selectRaw('equipment_id, SUM(jumlah) as total')
                ->groupBy('equipment_id')
                ->get();

            foreach ($items as $item) {

                $equipment = DB::table('equipment')
                    ->where('id', $item->equipment_id)
                    ->first();

                // Mencegah stok menjadi negatif ketika rollback
                if ($equipment->stok < $item->total) {
                    throw new \RuntimeException(
                        'Rollback tidak dapat dilakukan karena jumlah penyewaan melebihi stok fisik.'
                    );
                }

                // Mengembalikan mekanisme pengurangan stok sebelumnya
                DB::table('equipment')
                    ->where('id', $item->equipment_id)
                    ->decrement('stok', (int) $item->total);
            }
        });
    }
};
