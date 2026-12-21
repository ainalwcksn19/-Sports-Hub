<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    private const SNAP_URL =
    'https://app.sandbox.midtrans.com/snap/v1/transactions';

    private const API_URL =
    'https://api.sandbox.midtrans.com/v2';

    // Menyiapkan koneksi HTTP menuju Midtrans Sandbox
    private function client(): PendingRequest
    {
        if (config('midtrans.is_production')) {
            throw new RuntimeException(
                'Integrasi saat ini hanya tersedia untuk Sandbox.'
            );
        }

        $serverKey = config('midtrans.server_key');

        if (!$serverKey) {
            throw new RuntimeException(
                'Server Key Midtrans belum dikonfigurasi.'
            );
        }

        return Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(10);
    }

    // Membuat Snap Token berdasarkan data reservasi
    public function createToken(
        Payment $payment,
        Reservation $reservation,
        int $pageMinutes
    ): string {

        $customer = $reservation->customer;

        $minutes = (int) config(
            'fields.payment_timeout_minutes'
        );

        $startTime = $reservation->batas_pembayaran
            ->copy()
            ->subMinutes($minutes)
            ->timezone(config('fields.timezone'))
            ->format('Y-m-d H:i:s O');

        $response = $this->client()->post(
            self::SNAP_URL,
            [
                'transaction_details' => [
                    'order_id' => $payment->order_id,
                    'gross_amount' => (int) $payment->jumlah,
                ],

                'customer_details' => [
                    'first_name' => $customer->nama,
                    'email' => $customer->email,
                    'phone' => $customer->no_hp,
                ],

                // Menentukan metode pembayaran yang tersedia
                'enabled_payments' => [
                    'gopay',
                    'other_qris',
                    'bca_va',
                    'bni_va',
                    'bri_va',
                ],

                // Batas pembayaran dihitung sejak booking dibuat
                'expiry' => [
                    'start_time' => $startTime,
                    'unit' => 'minutes',
                    'duration' => $minutes,
                ],

                // Menentukan masa berlaku halaman pembayaran
                'page_expiry' => [
                    'duration' => $pageMinutes,
                    'unit' => 'minutes',
                ],
            ]
        )->throw();

        $token = $response->json('token');

        if (!is_string($token) || $token === '') {
            throw new RuntimeException(
                'Snap Token tidak berhasil diperoleh.'
            );
        }

        return $token;
    }

    // Memeriksa status transaksi langsung melalui API Midtrans
    public function status(string $orderId): ?array
    {
        $response = $this->client()->get(
            self::API_URL . '/'
                . rawurlencode($orderId)
                . '/status'
        );

        $data = $response->json();

        // Transaksi belum ditemukan jika metode pembayaran belum dipilih
        if (
            $response->status() === 404 ||
            (string) ($data['status_code'] ?? '') === '404'
        ) {
            return null;
        }

        $response->throw();

        if (
            !is_array($data) ||
            !isset($data['transaction_status'], $data['order_id'])
        ) {
            throw new RuntimeException(
                'Respons status transaksi tidak valid.'
            );
        }

        return $data;
    }

    // Meminta Midtrans mengakhiri transaksi yang belum dibayar
    public function expire(string $orderId): void
    {
        $this->client()->post(
            self::API_URL . '/'
                . rawurlencode($orderId)
                . '/expire'
        );

        // Hasil akhir tetap harus diperiksa melalui GET Status
    }

    // Meminta pembatalan transaksi yang masih pending
    public function cancelTransaction(string $orderId): void
    {
        $this->client()->post(
            self::API_URL . '/'
                . rawurlencode($orderId)
                . '/cancel'
        );

        // Status akhir diperiksa kembali melalui GET Status
    }

    // Membatalkan sesi Snap yang belum membentuk transaksi pembayaran
    public function cancelSnapSession(string $token): bool
    {
        $response = $this->client()->post(
            self::SNAP_URL . '/'
                . rawurlencode($token)
                . '/cancel'
        );

        // Memastikan Midtrans mengonfirmasi pembatalan sesi
        if (
            $response->successful()
            && filled($response->json('canceled_at'))
        ) {
            return true;
        }

        // Memeriksa sesi yang sebelumnya sudah dibatalkan
        $errors = (array) $response->json('error_messages');

        return $response->clientError()
            && in_array('token already canceled', $errors, true);
    }

    // Memeriksa keaslian webhook Midtrans
    public function validSignature(array $data): bool
    {
        // Mengambil key untuk verifikasi notifikasi pembayaran
        $secretKey = config('midtrans.signature_secret_key');

        // Memastikan key tersedia dan aplikasi menggunakan Sandbox
        if (!$secretKey || config('midtrans.is_production')) {
            return false;
        }

        // Membentuk signature berdasarkan informasi transaksi
        $signature = hash(
            'sha512',
            $data['order_id']
                . $data['status_code']
                . $data['gross_amount']
                . $secretKey
        );

        // Membandingkan signature dengan notifikasi dari Midtrans
        return hash_equals(
            $signature,
            $data['signature_key']
        );
    }
}
