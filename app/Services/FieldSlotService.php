<?php

namespace App\Services;

use App\Models\Field;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FieldSlotService
{
    // Menggunakan aturan jadwal yang sama dengan modul reservasi
    public function __construct(
        private ReservationScheduleService $schedule
    ) {}

    public function forDate(
        Field $field,
        string $date
    ): array {

        // Memastikan struktur tabel reservasi tersedia
        if (
            !Schema::hasTable('reservations') ||
            !Schema::hasColumns('reservations', [
                'field_id',
                'tanggal',
                'jam_mulai',
                'jam_selesai',
                'status',
                'batas_pembayaran',
            ])
        ) {
            throw new HttpException(
                503,
                'Jadwal belum tersedia.'
            );
        }

        // Mengambil jadwal reservasi yang masih memblokir lapangan
        $reservations = $this->schedule
            ->reservationsForDate(
                $field,
                $date
            );

        // Menentukan batas waktu pemesanan slot secara online
        $cutoff = CarbonImmutable::now(
            config('fields.timezone')
        )->addMinutes(
            (int) config('fields.payment_timeout_minutes')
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

            // Memeriksa apakah waktu pemesanan slot sudah ditutup
            $past = CarbonImmutable::parse(
                "{$date} {$start}",
                config('fields.timezone')
            )->lessThanOrEqualTo($cutoff);

            // Memeriksa bentrok menggunakan service jadwal
            $occupied = $this->schedule->isOccupied(
                $reservations,
                $start,
                $end
            );

            // Menentukan status setiap slot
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
