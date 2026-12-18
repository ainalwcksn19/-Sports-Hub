<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Field extends Model
{
    protected $fillable = [
        'nama',
        'jenis',
        'tarif_per_jam',
        'foto',
        'deskripsi',
        'fasilitas',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tarif_per_jam' => 'decimal:2',
            'fasilitas' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->foto
            ? asset('storage/' . $this->foto)
            : asset('images/court-placeholder.svg');
    }
}
