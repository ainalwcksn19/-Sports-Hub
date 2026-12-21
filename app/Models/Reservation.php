<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Reservation extends Model
{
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
}
