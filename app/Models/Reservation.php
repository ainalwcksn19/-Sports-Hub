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
}
