<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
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

    // Mencegah token ikut ditampilkan ketika model diserialisasi
    protected $hidden = [
        'snap_token',
    ];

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
}
