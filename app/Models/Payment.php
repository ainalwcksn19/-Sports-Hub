<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    // Daftar status pembayaran beserta label yang ditampilkan
    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu Pembayaran',
        'lunas' => 'Lunas',
        'gagal' => 'Tidak Berhasil',
        'kedaluwarsa' => 'Kedaluwarsa',
        'perlu_tinjau' => 'Perlu Ditinjau',
    ];

    // Kolom yang dapat diisi melalui model
    protected $fillable = [
        'reservation_id',
        'provider',
        'order_id',
        'transaction_id',
        'snap_token',
        'page_expires_at',
        'jumlah',
        'metode',
        'status',
        'gateway_status',
        'paid_at',
        'review_reason',
    ];

    // Mencegah token pembayaran ikut ditampilkan saat serialisasi
    protected $hidden = [
        'snap_token',
    ];

    // Menentukan tipe data pada kolom pembayaran
    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'paid_at' => 'datetime',
            'page_expires_at' => 'datetime',
        ];
    }

    // Setiap pembayaran terhubung dengan satu reservasi
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    // Menentukan label berdasarkan status transaksi pembayaran
    public function statusLabel(): string
    {
        if (
            $this->status === 'gagal'
            && in_array(
                $this->gateway_status,
                ['cancel', 'snap_cancelled'],
                true
            )
        ) {
            return 'Dibatalkan';
        }

        return self::STATUS_LABELS[$this->status]
            ?? $this->status;
    }

    // Menentukan apakah pembayaran dapat diperiksa melalui Midtrans
    public function canCheckStatus(): bool
    {
        return $this->provider === 'midtrans'
            && $this->reservation?->sumber === 'online'
            && filled($this->order_id)
            && $this->status !== 'perlu_tinjau';
    }
}
