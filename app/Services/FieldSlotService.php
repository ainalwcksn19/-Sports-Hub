<?php

namespace App\Services;

use App\Models\Field;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FieldSlotService
{
    public function forDate(Field $field, string $date): array
    {
        // Memastikan tabel dan kolom reservasi tersedia
        if (
            !Schema::hasTable('reservations') ||
            !Schema::hasColumns('reservations', [
                'field_id',
                'tanggal',
                'jam_mulai',
                'jam_selesai',
                'status',
            ])
        ) {
            throw new HttpException(
                503,
                'Jadwal belum tersedia. Modul reservasi masih dalam pengembangan.'
            );
        }

        // Mengambil reservasi yang memblokir jadwal lapangan
        $reservations = DB::table('reservations')
            ->where('field_id', $field->id)
            ->whereDate('tanggal', $date)
            ->whereIn('status', config('fields.blocking_statuses'))
            ->get([
                'jam_mulai',
                'jam_selesai',
            ]);

        // Mengambil waktu saat ini
        $now = CarbonImmutable::now(
            config('fields.timezone')
        );

        $slots = [];

        // Membentuk slot berdasarkan jam operasional
        for (
            $hour = (int) config('fields.opening_hour');
            $hour < (int) config('fields.closing_hour');
            $hour++
        ) {
            $start = sprintf('%02d:00', $hour);
            $end = sprintf('%02d:00', $hour + 1);

            // Memeriksa apakah waktu slot sudah berlalu
            $past = CarbonImmutable::parse(
                "{$date} {$start}",
                config('fields.timezone')
            )->lessThanOrEqualTo($now);

            // Memeriksa apakah slot bertabrakan dengan reservasi
            $occupied = $reservations->contains(
                fn($reservation) =>
                substr((string) $reservation->jam_mulai, 0, 5) < $end &&
                    substr((string) $reservation->jam_selesai, 0, 5) > $start
            );

            // Menentukan status slot
            $slots[] = [
                'jam_mulai' => $start,
                'jam_selesai' => $end,
                'status' => $past
                    ? 'lewat'
                    : ($occupied ? 'terisi' : 'tersedia'),
            ];
        }

        return $slots;
    }
}
