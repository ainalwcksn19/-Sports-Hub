<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Payment;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReservationPaymentService
{
    public function __construct(
        private MidtransService $midtrans,
        private EquipmentStockService $stock
    ) {}

    // Memastikan nominal merupakan bilangan rupiah utuh
    private function rupiah($value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        if (
            !preg_match(
                '/^\d{1,10}(?:\.0{1,2})?$/D',
                (string) $value
            )
        ) {
            return null;
        }

        return (int) $value;
    }

    // Memeriksa apakah batas pembayaran telah berakhir
    private function isDue(Reservation $reservation): bool
    {
        return $reservation->batas_pembayaran !== null
            && $reservation->batas_pembayaran
            ->lessThanOrEqualTo(now());
    }

    // Mengunci lapangan dan reservasi selama perubahan pembayaran
    private function lockedReservation(
        Reservation $reservation
    ): Reservation {

        Field::query()
            ->lockForUpdate()
            ->findOrFail($reservation->field_id);

        return Reservation::query()
            ->lockForUpdate()
            ->findOrFail($reservation->id);
    }

    // Mengakhiri reservasi dan membebaskan penggunaan peralatan
    private function closeReservation(
        Reservation $reservation,
        string $status
    ): void {

        if ($reservation->status !== 'menunggu_pembayaran') {
            return;
        }

        $reservation->update([
            'status' => $status,
        ]);

        $this->stock->release($reservation);
    }

    // Menyiapkan pembayaran yang akan dibuka melalui Snap
    public function start(Reservation $reservation): Payment
    {
        return DB::transaction(function () use ($reservation) {

            $reservation = $this->lockedReservation(
                $reservation
            );

            if (
                $reservation->sumber !== 'online' ||
                $reservation->status !== 'menunggu_pembayaran' ||
                !$reservation->batas_pembayaran ||
                $this->isDue($reservation)
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'Reservasi tidak dapat dibayar.',
                ]);
            }

            $amount = $this->rupiah(
                $reservation->total_biaya
            );

            if (!$amount || $amount <= 0) {
                throw ValidationException::withMessages([
                    'payment' => 'Nominal pembayaran tidak valid.',
                ]);
            }

            // Mengambil pembayaran yang sudah dibuat sebelumnya
            $payment = $reservation->payment()
                ->lockForUpdate()
                ->first();

            if ($payment) {

                if (
                    $payment->status !== 'menunggu' ||
                    $payment->provider !== 'midtrans'
                ) {
                    throw ValidationException::withMessages([
                        'payment' => 'Pembayaran tidak dapat dilanjutkan.',
                    ]);
                }

                if ($payment->snap_token) {
                    return $payment;
                }
            }

            // Memastikan waktu masih mencukupi untuk membuat token
            $remainingSeconds = now()->diffInSeconds(
                $reservation->batas_pembayaran,
                false
            );

            if ($remainingSeconds < 30) {
                throw ValidationException::withMessages([
                    'payment' => 'Waktu pembayaran terlalu singkat untuk memulai transaksi.',
                ]);
            }

            // Membuat identitas pembayaran yang unik
            if (!$payment) {
                $payment = $reservation->payment()->create([
                    'provider' => 'midtrans',

                    'order_id' => 'SH-'
                        . $reservation->id
                        . '-'
                        . Str::ulid(),

                    'jumlah' => $amount,
                    'status' => 'menunggu',
                ]);
            }

            // Masa berlaku halaman Snap dalam satuan menit
            $pageMinutes = max(
                5,
                (int) ceil($remainingSeconds / 60)
            );

            $token = $this->midtrans->createToken(
                $payment,
                $reservation,
                $pageMinutes
            );

            // Menyimpan token agar tidak membuat transaksi berulang
            $payment->update([
                'snap_token' => $token,
                'page_expires_at' => now()->addMinutes(
                    $pageMinutes
                ),
            ]);

            return $payment;
        });
    }

    // Menandai pembayaran yang memerlukan pemeriksaan manual
    private function review(
        Payment $payment,
        Reservation $reservation,
        string $reason
    ): Payment {

        $payment->update([
            'status' => 'perlu_tinjau',
            'review_reason' => $reason,
        ]);

        if ($this->isDue($reservation)) {
            $this->closeReservation(
                $reservation,
                'kedaluwarsa'
            );
        }

        Log::warning(
            'Pembayaran memerlukan pemeriksaan admin.',
            [
                'order_id' => $payment->order_id,
                'reason' => $reason,
            ]
        );

        return $payment;
    }

    // Memeriksa waktu pembayaran yang dilaporkan oleh Midtrans
    private function verifiedBeforeDeadline(
        Reservation $reservation,
        array $remote
    ): bool {

        if (!$reservation->batas_pembayaran) {
            return false;
        }

        $verifiedAt = CarbonImmutable::now();

        // Menggunakan waktu settlement jika tersedia
        if (
            ($remote['transaction_status'] ?? '') === 'settlement' &&
            !empty($remote['settlement_time'])
        ) {

            try {

                $verifiedAt = CarbonImmutable::parse(
                    $remote['settlement_time'],
                    config('fields.timezone')
                );
            } catch (Throwable $e) {

                return false;
            }
        }

        return $verifiedAt->lessThan(
            $reservation->batas_pembayaran
        );
    }

    // Membatalkan reservasi online yang belum dibayar
    public function cancel(Reservation $reservation): Reservation
    {
        return DB::transaction(function () use ($reservation) {

            // Mengunci lapangan dan reservasi selama proses pembatalan
            $reservation = $this->lockedReservation($reservation);

            // Mengambil dan mengunci data pembayaran
            $payment = $reservation->payment()
                ->lockForUpdate()
                ->first();

            $reservation->setRelation('payment', $payment);

            // Memastikan reservasi memenuhi syarat pembatalan
            if (!$reservation->canCancelOnline()) {

                throw ValidationException::withMessages([
                    'payment' => 'Reservasi tidak dapat dibatalkan.',
                ]);
            }

            // Membatalkan reservasi yang belum memiliki transaksi
            if (!$payment) {

                $this->closeReservation($reservation, 'batal');

                return $reservation->load('payment');
            }

            // Memastikan identitas transaksi tersedia
            if (!$payment->order_id) {

                throw ValidationException::withMessages([
                    'payment' => 'Identitas pembayaran tidak tersedia.',
                ]);
            }

            // Memeriksa status pembayaran langsung ke Midtrans
            $remote = $this->midtrans->status($payment->order_id);

            // Menangani sesi Snap sebelum metode pembayaran dipilih
            if ($remote === null) {

                if (!$payment->snap_token) {

                    throw ValidationException::withMessages([
                        'payment' => 'Sesi pembayaran belum dapat dipastikan.',
                    ]);
                }

                $sessionCancelled = $this->midtrans->cancelSnapSession(
                    $payment->snap_token
                );

                // Memeriksa kemungkinan transaksi terbentuk saat pembatalan
                $remote = $this->midtrans->status(
                    $payment->order_id
                );

                // Membuka jadwal hanya jika sesi sudah dipastikan dibatalkan
                if ($remote === null && $sessionCancelled) {

                    $payment->update([
                        'status' => 'gagal',
                        'gateway_status' => 'snap_cancelled',
                    ]);

                    $this->closeReservation($reservation, 'batal');

                    return $reservation->load('payment');
                }

                // Mempertahankan jadwal jika hasil masih belum pasti
                if ($remote === null) {
                    return $reservation->load('payment');
                }
            }

            // Memastikan identitas dan nominal transaksi sesuai
            $remoteAmount = $this->rupiah(
                $remote['gross_amount'] ?? null
            );

            if (
                $remote['order_id'] !== $payment->order_id
                || $remoteAmount === null
                || $remoteAmount !== $this->rupiah($payment->jumlah)
                || $remoteAmount !== $this->rupiah(
                    $reservation->total_biaya
                )
                || (
                    isset($remote['currency'])
                    && $remote['currency'] !== 'IDR'
                )
            ) {

                $this->review(
                    $payment,
                    $reservation,
                    'Identitas atau nominal transaksi tidak sesuai.'
                );

                return $reservation->fresh(['payment']);
            }

            // Meminta pembatalan jika transaksi masih menunggu pembayaran
            if ($remote['transaction_status'] === 'pending') {

                $this->midtrans->cancelTransaction(
                    $payment->order_id
                );
            }

            // Memeriksa kembali status akhir pembayaran dan reservasi
            $this->sync($reservation);

            return $reservation->fresh(['payment']);
        });
    }

    // Menyelaraskan status pembayaran dan reservasi dengan Midtrans
    public function sync(
        Reservation $reservation
    ): ?Payment {

        return DB::transaction(function () use ($reservation) {

            $reservation = $this->lockedReservation(
                $reservation
            );

            $payment = $reservation->payment()
                ->lockForUpdate()
                ->first();

            $due = $this->isDue($reservation);

            // Reservasi tanpa transaksi pembayaran
            if (!$payment) {

                if ($due) {
                    $this->closeReservation(
                        $reservation,
                        'kedaluwarsa'
                    );
                }

                return null;
            }

            // Pembayaran selain Midtrans tidak diperiksa melalui API
            if ($payment->provider !== 'midtrans') {
                return $payment;
            }

            // Transaksi dalam pemeriksaan tidak diselesaikan otomatis
            if ($payment->status === 'perlu_tinjau') {

                if ($due) {
                    $this->closeReservation(
                        $reservation,
                        'kedaluwarsa'
                    );
                }

                return $payment;
            }

            // Memeriksa status dari server Midtrans
            $remote = $this->midtrans->status(
                $payment->order_id
            );

            // Mengakhiri transaksi pending setelah batas pembayaran
            if (
                $due &&
                $payment->status === 'menunggu' &&
                ($remote['transaction_status'] ?? null) === 'pending'
            ) {

                $this->midtrans->expire(
                    $payment->order_id
                );

                // Memastikan hasil akhir setelah permintaan expiry
                $remote = $this->midtrans->status(
                    $payment->order_id
                );
            }

            // Transaksi belum ditemukan pada server Midtrans
            if ($remote === null) {

                $pageEnd = $payment->page_expires_at
                    ?? $reservation->batas_pembayaran;

                // Menunggu hingga halaman Snap berakhir
                // serta memberi waktu pemeriksaan tambahan
                if (
                    $due &&
                    $payment->status === 'menunggu' &&
                    $pageEnd &&
                    $pageEnd->copy()
                    ->addMinutes(2)
                    ->lessThanOrEqualTo(now())
                ) {

                    $payment->update([
                        'status' => 'kedaluwarsa',
                        'gateway_status' => 'not_found',
                    ]);

                    $this->closeReservation(
                        $reservation,
                        'kedaluwarsa'
                    );
                }

                return $payment;
            }

            // Memastikan transaksi dan nominal pembayaran sesuai
            $remoteAmount = $this->rupiah(
                $remote['gross_amount'] ?? null
            );

            if (
                $remote['order_id'] !== $payment->order_id ||
                $remoteAmount === null ||
                $remoteAmount !== $this->rupiah($payment->jumlah) ||
                $remoteAmount !== $this->rupiah($reservation->total_biaya) ||
                (
                    isset($remote['currency']) &&
                    $remote['currency'] !== 'IDR'
                )
            ) {

                return $this->review(
                    $payment,
                    $reservation,
                    'Identitas atau nominal transaksi tidak sesuai.'
                );
            }

            $status = $remote['transaction_status'];

            // Menangani perubahan pada transaksi yang sudah lunas
            if ($payment->status === 'lunas') {

                if (in_array($status, [
                    'refund',
                    'partial_refund',
                    'chargeback',
                    'partial_chargeback',
                    'deny',
                    'cancel',
                ], true)) {

                    $payment->update([
                        'gateway_status' => $status,
                    ]);

                    return $this->review(
                        $payment,
                        $reservation,
                        'Status pembayaran berubah setelah dinyatakan lunas.'
                    );
                }

                // Mencegah notifikasi berulang mengubah status lunas
                if ($status === 'settlement') {
                    $payment->update([
                        'gateway_status' => 'settlement',
                    ]);
                }

                return $payment;
            }

            // Menyimpan informasi transaksi dari Midtrans
            $payment->update([
                'transaction_id' =>
                $remote['transaction_id']
                    ?? $payment->transaction_id,

                'metode' =>
                $remote['payment_type']
                    ?? $payment->metode,

                'gateway_status' => $status,
            ]);

            // Menangani pembayaran yang berhasil
            if (in_array($status, [
                'settlement',
                'capture',
            ], true)) {

                // Transaksi dengan pemeriksaan fraud belum dianggap lunas
                if (
                    ($remote['fraud_status'] ?? '') === 'challenge'
                ) {
                    return $payment;
                }

                if (
                    (string) ($remote['status_code'] ?? '') !== '200' ||
                    (
                        isset($remote['fraud_status']) &&
                        $remote['fraud_status'] !== 'accept'
                    )
                ) {

                    return $this->review(
                        $payment,
                        $reservation,
                        'Status keberhasilan pembayaran belum dapat dipastikan.'
                    );
                }

                // Mencegah pembayaran terlambat mengaktifkan reservasi lama
                if (
                    $payment->status !== 'menunggu' ||
                    $reservation->status !== 'menunggu_pembayaran' ||
                    !$this->verifiedBeforeDeadline(
                        $reservation,
                        $remote
                    )
                ) {

                    $payment->update([
                        'paid_at' => $payment->paid_at ?? now(),
                    ]);

                    return $this->review(
                        $payment,
                        $reservation,
                        'Pembayaran berhasil, tetapi reservasi sudah berakhir atau pembayaran melewati batas waktu.'
                    );
                }

                // Pembayaran dan reservasi diperbarui dalam satu transaksi
                $payment->update([
                    'status' => 'lunas',
                    'paid_at' => $payment->paid_at ?? now(),
                    'review_reason' => null,
                ]);

                $reservation->update([
                    'status' => 'dipesan',
                ]);

                return $payment;
            }

            // Mengakhiri reservasi setelah Midtrans menyatakan transaksi expire
            if ($status === 'expire') {

                $payment->update([
                    'status' => 'kedaluwarsa',
                ]);

                $this->closeReservation(
                    $reservation,
                    'kedaluwarsa'
                );

                return $payment;
            }

            // Mengakhiri reservasi yang dibatalkan oleh penyedia pembayaran
            if ($status === 'cancel') {

                $payment->update([
                    'status' => 'gagal',
                ]);

                $this->closeReservation(
                    $reservation,
                    'batal'
                );

                return $payment;
            }

            // Menangani pengembalian dana atau dispute
            if (in_array($status, [
                'refund',
                'partial_refund',
                'chargeback',
                'partial_chargeback',
            ], true)) {

                return $this->review(
                    $payment,
                    $reservation,
                    'Transaksi memerlukan pemeriksaan pengembalian dana.'
                );
            }

            // Transaksi ditolak dapat dicoba kembali selama Snap masih aktif
            if ($status === 'deny' && $due) {

                $pageEnd = $payment->page_expires_at
                    ?? $reservation->batas_pembayaran;

                if (
                    $payment->status === 'menunggu' &&
                    $pageEnd &&
                    $pageEnd->copy()
                    ->addMinutes(2)
                    ->lessThanOrEqualTo(now())
                ) {

                    $payment->update([
                        'status' => 'gagal',
                    ]);

                    $this->closeReservation(
                        $reservation,
                        'kedaluwarsa'
                    );
                }
            }

            return $payment;
        });
    }
}
