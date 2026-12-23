<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Field extends Model
{
    // Atribut yang dapat diisi melalui mass assignment
    protected $fillable = [
        'nama',
        'jenis',
        'tarif_per_jam',
        'foto',
        'deskripsi',
        'fasilitas',
        'status',
    ];

    // Konversi tipe data atribut
    protected function casts(): array
    {
        return [
            'tarif_per_jam' => 'decimal:2',
            'fasilitas' => 'array',
        ];
    }

    // Menyaring lapangan yang berstatus aktif
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    // Relasi satu lapangan dengan banyak reservasi
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    // Menghasilkan URL foto lapangan
    public function getPhotoUrlAttribute(): string
    {
        // Menampilkan foto apabila tersedia pada penyimpanan
        if ($this->foto && Storage::disk('public')->exists($this->foto)) {
            return asset('storage/' . $this->foto);
        }

        // Menampilkan gambar bawaan jika foto tidak tersedia
        return asset('images/court-placeholder.svg');
    }
}
