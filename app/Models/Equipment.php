<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    // Wajib ditulis: "equipment" tidak punya bentuk jamak,
    // jadi Laravel tidak bisa menebak nama tabelnya dengan benar
    protected $table = 'equipment';

    // Kolom yang boleh diisi lewat create() dan update()
    protected $fillable = [
        'nama',
        'kategori',
        'stok',
        'tarif',
        'kondisi',
    ];

    // Stok dibaca sebagai angka bulat
    protected function casts(): array
    {
        return [
            'stok' => 'integer',
        ];
    }

    // Filter stok menipis, dipanggil dengan: Equipment::lowStock()
    public function scopeLowStock($query)
    {
        return $query->where('stok', '<=', config('equipment.low_stock_threshold'));
    }

    // Mengecek apakah satu peralatan stoknya menipis
    public function isLowStock(): bool
    {
        return $this->stok <= config('equipment.low_stock_threshold');
    }
}