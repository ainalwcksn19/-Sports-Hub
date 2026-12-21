<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    // Daftar status reservasi yang digunakan oleh sistem
    public const STATUSES = [
        'menunggu_pembayaran',
        'dipesan',
        'selesai',
        'batal',
        'kedaluwarsa',
    ];

    // Kolom yang dapat diisi melalui proses penyimpanan data
    protected $fillable = [
        'customer_id',
        'field_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'total_biaya',
        'sumber',
        'status',
        'batas_pembayaran',
    ];

    // Menyesuaikan tipe data ketika diakses melalui model
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_biaya' => 'decimal:2',
            'batas_pembayaran' => 'datetime',
        ];
    }

    // Mengambil reservasi yang masih memblokir jadwal
    public function scopeBlocking(Builder $query): Builder
    {
        return $query
            ->whereIn(
                'reservations.status',
                config('fields.blocking_statuses')
            )
            ->where(function ($query) {

                $query->where(
                    'reservations.status',
                    '!=',
                    'menunggu_pembayaran'
                )
                    ->orWhereNull(
                        'reservations.batas_pembayaran'
                    )
                    ->orWhere(
                        'reservations.batas_pembayaran',
                        '>',
                        now()
                    )

                    // Mempertahankan jadwal jika transaksi masih diperiksa
                    ->orWhereExists(function ($payment) {

                        $payment->selectRaw('1')
                            ->from('payments')
                            ->whereColumn(
                                'payments.reservation_id',
                                'reservations.id'
                            )
                            ->where('payments.provider', 'midtrans')
                            ->where('payments.status', 'menunggu');
                    });
            });
    }

    // Setiap reservasi dimiliki oleh satu pelanggan
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // Setiap reservasi menggunakan satu lapangan
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    // Setiap reservasi dapat menggunakan beberapa peralatan
    public function equipments(): BelongsToMany
    {
        return $this->belongsToMany(
            Equipment::class,
            'equipment_reservation'
        )
            ->withPivot([
                'jumlah',
                'tarif',
                'dikembalikan_pada',
            ])
            ->withTimestamps();
    }

    // Setiap reservasi memiliki satu data pembayaran
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    // Menentukan status reservasi yang ditampilkan kepada pelanggan
    public function effectiveStatus(): string
    {
        $payment = $this->payment;

        $deadlinePassed =
            $this->batas_pembayaran !== null
            && $this->batas_pembayaran->lessThanOrEqualTo(now());

        // Memastikan transaksi Midtrans yang belum pasti tetap ditahan
        $checkingPayment =
            $payment?->provider === 'midtrans'
            && $payment?->status === 'menunggu';

        // Menampilkan reservasi kedaluwarsa meski scheduler belum berjalan
        if (
            $this->status === 'menunggu_pembayaran'
            && $deadlinePassed
            && !$checkingPayment
        ) {
            return 'kedaluwarsa';
        }

        return $this->status;
    }

    // Memfilter riwayat berdasarkan status reservasi yang ditampilkan
    public function scopeHistoryStatus(
        Builder $query,
        string $status
    ): Builder {

        if ($status === 'menunggu_pembayaran') {
            return $query
                ->where('reservations.status', 'menunggu_pembayaran')
                ->blocking();
        }

        if ($status === 'kedaluwarsa') {

            return $query->where(function ($query) {

                $query->where('reservations.status', 'kedaluwarsa')

                    // Memeriksa reservasi yang belum diproses scheduler
                    ->orWhere(function ($query) {

                        $query
                            ->where(
                                'reservations.status',
                                'menunggu_pembayaran'
                            )
                            ->whereNotNull(
                                'batas_pembayaran'
                            )
                            ->where(
                                'batas_pembayaran',
                                '<=',
                                now()
                            )
                            ->whereDoesntHave(
                                'payment',
                                function ($payment) {

                                    $payment
                                        ->where('provider', 'midtrans')
                                        ->where('status', 'menunggu');
                                }
                            );
                    });
            });
        }

        return $query->where('reservations.status', $status);
    }

    // Menentukan apakah reservasi masih dapat dibatalkan pelanggan
    public function canCancelOnline(): bool
    {
        $payment = $this->payment;

        return $this->sumber === 'online'
            && $this->status === 'menunggu_pembayaran'
            && $this->batas_pembayaran !== null
            && $this->batas_pembayaran->greaterThan(now())
            && (
                !$payment
                || (
                    $payment->provider === 'midtrans'
                    && $payment->status === 'menunggu'
                )
            );
    }
}
