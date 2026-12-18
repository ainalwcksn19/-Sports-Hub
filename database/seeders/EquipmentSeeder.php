<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['nama' => 'Bola Futsal', 'kategori' => 'Bola', 'stok' => 12, 'tarif' => 15000, 'kondisi' => 'baik'],
            ['nama' => 'Bola Basket', 'kategori' => 'Bola', 'stok' => 8, 'tarif' => 15000, 'kondisi' => 'baik'],
            ['nama' => 'Bola Voli', 'kategori' => 'Bola', 'stok' => 4, 'tarif' => 12000, 'kondisi' => 'baik'],
            ['nama' => 'Raket Badminton', 'kategori' => 'Raket', 'stok' => 16, 'tarif' => 10000, 'kondisi' => 'baik'],
            ['nama' => 'Shuttlecock (tabung)', 'kategori' => 'Aksesori', 'stok' => 3, 'tarif' => 25000, 'kondisi' => 'baik'],
            ['nama' => 'Rompi Latihan', 'kategori' => 'Rompi', 'stok' => 20, 'tarif' => 5000, 'kondisi' => 'baik'],
            ['nama' => 'Net Voli Portabel', 'kategori' => 'Net', 'stok' => 2, 'tarif' => 30000, 'kondisi' => 'rusak_ringan'],
            ['nama' => 'Sepatu Futsal (sewa)', 'kategori' => 'Sepatu', 'stok' => 10, 'tarif' => 20000, 'kondisi' => 'baik'],
        ];

        foreach ($items as $item) {
            // Jika nama sudah ada, tidak dibuat lagi (aman dijalankan berulang)
            Equipment::firstOrCreate(['nama' => $item['nama']], $item);
        }
    }
}