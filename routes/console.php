<?php

use App\Models\Reservation;
use App\Services\ReservationPaymentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Memeriksa reservasi yang melewati batas pembayaran
Artisan::command('reservations:expire', function () {

    $service = app(ReservationPaymentService::class);

    $failed = 0;

    Reservation::query()
        ->where('sumber', 'online')
        ->where('status', 'menunggu_pembayaran')
        ->whereNotNull('batas_pembayaran')
        ->where('batas_pembayaran', '<=', now())
        ->chunkById(50, function ($reservations) use (
            $service,
            &$failed
        ) {

            foreach ($reservations as $reservation) {

                try {
                    // Memastikan status pembayaran sebelum membuka jadwal
                    $service->sync($reservation);
                } catch (Throwable $e) {

                    $failed++;

                    Log::warning('Pemeriksaan reservasi gagal.', [
                        'reservation_id' => $reservation->id,
                        'exception' => $e::class,
                    ]);
                }
            }
        });

    $this->info('Pemeriksaan reservasi selesai.');

    return $failed > 0 ? 1 : 0;
})->purpose('Memeriksa reservasi yang melewati batas pembayaran');

// Menjalankan pemeriksaan setiap satu menit
Schedule::command('reservations:expire')
    ->everyMinute()
    ->withoutOverlapping(10);
