<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Reservation extends Model
{
    // Kolom yang boleh diisi
    protected $fillable = [
        'customer_id',
        'field_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'total_biaya',
        'status',
        'status_pembayaran',
        'batas_pembayaran',
    ];

    // Mengatur tipe data
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_biaya' => 'decimal:2',
            'batas_pembayaran' => 'datetime',
        ];
    }

    // Relasi dengan pelanggan
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // Relasi dengan lapangan
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    // Relasi dengan peralatan
    public function equipments(): BelongsToMany
    {
        return $this->belongsToMany(
            Equipment::class,
            'equipment_reservation'
        )
        ->withPivot([
            'jumlah',
            'tarif',
            'dikembalikan_pada'
        ])
        ->withTimestamps();
    }
}
