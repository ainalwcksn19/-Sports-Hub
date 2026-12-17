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
        // Jangan tampilkan slot kosong palsu sebelum modul reservasi tersedia.
        if (! Schema::hasTable('reservations') || ! Schema::hasColumns('reservations', [
            'field_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'status',
        ])) {
            throw new HttpException(503, 'Jadwal belum tersedia. Modul reservasi masih dalam pengembangan.');
        }

        // Hold tetap memblokir slot sampai scheduler/payment service mengubah status.
        $reservations = DB::table('reservations')
            ->where('field_id', $field->id)
            ->whereDate('tanggal', $date)
            ->whereIn('status', ['menunggu_pembayaran', 'dipesan'])
            ->get(['jam_mulai', 'jam_selesai']);

        $now = CarbonImmutable::now(config('fields.timezone'));
        $slots = [];
        for ($hour = (int) config('fields.opening_hour'); $hour < (int) config('fields.closing_hour'); $hour++) {
            $start = sprintf('%02d:00', $hour);
            $end = sprintf('%02d:00', $hour + 1);
            $past = CarbonImmutable::parse("{$date} {$start}", config('fields.timezone'))->lessThanOrEqualTo($now);
            $occupied = $reservations->contains(fn ($r) =>
                substr((string) $r->jam_mulai, 0, 5) < $end && substr((string) $r->jam_selesai, 0, 5) > $start
            );
            $slots[] = [
                'jam_mulai' => $start,
                'jam_selesai' => $end,
                'status' => $past ? 'lewat' : ($occupied ? 'terisi' : 'tersedia'),
            ];
        }
        return $slots;
    }
}
