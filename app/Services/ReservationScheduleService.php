<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ReservationScheduleService
{
    // Memvalidasi jam bermain berdasarkan jam operasional
    public function validateHours(
        string $start,
        string $end
    ): void {

        $opening = sprintf(
            '%02d:00',
            config('fields.opening_hour')
        );

        $closing = sprintf(
            '%02d:00',
            config('fields.closing_hour')
        );

        if ($start >= $end) {
            throw ValidationException::withMessages([
                'jam_selesai' =>
                'Jam selesai harus lebih besar dari jam mulai.',
            ]);
        }

        if ($start < $opening || $end > $closing) {
            throw ValidationException::withMessages([
                'jam_mulai' =>
                "Reservasi harus berada pada jam {$opening} - {$closing}.",
            ]);
        }

        // Jadwal penyewaan menggunakan kelipatan satu jam
        if (
            substr($start, 3, 2) !== '00' ||
            substr($end, 3, 2) !== '00'
        ) {
            throw ValidationException::withMessages([
                'jam_mulai' =>
                'Jadwal reservasi harus menggunakan kelipatan satu jam.',
            ]);
        }
    }

    // Mengambil reservasi yang memblokir jadwal pada tanggal tertentu
    public function reservationsForDate(
        Field $field,
        string $date,
        ?int $ignoreId = null,
        bool $lock = false
    ): Collection {

        $query = Reservation::query()
            ->blocking()
            ->where('field_id', $field->id)
            ->whereDate('tanggal', $date);

        // Mengabaikan reservasi yang sedang diedit
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        // Mengunci data selama validasi penyimpanan
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->toBase()->get([
            'id',
            'jam_mulai',
            'jam_selesai',
        ]);
    }

    // Memeriksa apakah rentang waktu bertabrakan
    public function isOccupied(
        Collection $reservations,
        string $start,
        string $end
    ): bool {

        return $reservations->contains(
            function ($reservation) use ($start, $end) {

                // Menyeragamkan format waktu menjadi jam dan menit
                $reservedStart = substr(
                    $reservation->jam_mulai,
                    0,
                    5
                );

                $reservedEnd = substr(
                    $reservation->jam_selesai,
                    0,
                    5
                );

                return $reservedStart < $end
                    && $reservedEnd > $start;
            }
        );
    }

    // Memastikan lapangan tersedia sebelum reservasi disimpan
    public function assertAvailable(
        Field $field,
        string $date,
        string $start,
        string $end,
        ?int $ignoreId = null,
        bool $lock = false,
        bool $allowInactive = false
    ): void {

        if (
            !$allowInactive &&
            $field->status !== 'aktif'
        ) {
            throw ValidationException::withMessages([
                'field_id' =>
                'Lapangan sedang tidak aktif.',
            ]);
        }

        $this->validateHours($start, $end);

        $reservations = $this->reservationsForDate(
            $field,
            $date,
            $ignoreId,
            $lock
        );

        if ($this->isOccupied(
            $reservations,
            $start,
            $end
        )) {
            throw ValidationException::withMessages([
                'jam_mulai' =>
                'Jadwal bentrok! Lapangan sudah dipesan pada jam tersebut.',
            ]);
        }
    }

    // Memvalidasi status berdasarkan waktu berakhirnya reservasi
    public function validateStatusTime(
        string $date,
        string $end,
        string $status
    ): void {

        $now = CarbonImmutable::now(
            config('fields.timezone')
        );

        $endTime = CarbonImmutable::parse(
            "{$date} {$end}",
            config('fields.timezone')
        );

        if (
            $status === 'selesai' &&
            $endTime->greaterThan($now)
        ) {
            throw ValidationException::withMessages([
                'status' =>
                'Reservasi belum dapat diselesaikan karena waktu bermain belum berakhir.',
            ]);
        }

        if (
            $status === 'dipesan' &&
            $endTime->lessThanOrEqualTo($now)
        ) {
            throw ValidationException::withMessages([
                'tanggal' =>
                'Waktu reservasi sudah berlalu.',
            ]);
        }
    }

    // Memastikan booking online dilakukan untuk jadwal mendatang
    public function assertFutureStart(
        string $date,
        string $start
    ): void {

        $now = CarbonImmutable::now(
            config('fields.timezone')
        );

        $startTime = CarbonImmutable::parse(
            "{$date} {$start}",
            config('fields.timezone')
        );

        if ($startTime->lessThanOrEqualTo($now)) {
            throw ValidationException::withMessages([
                'jam_mulai' =>
                'Pilih jadwal bermain yang belum berlalu.',
            ]);
        }
    }
}
