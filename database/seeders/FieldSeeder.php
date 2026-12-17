<?php

namespace Database\Seeders;

use App\Models\Field;
use Illuminate\Database\Seeder;

class FieldSeeder extends Seeder
{
    public function run(): void
    {
        $fields = [
            ['nama' => 'Futsal Court A', 'jenis' => 'Futsal', 'tarif_per_jam' => 100000],
            ['nama' => 'Futsal Court B', 'jenis' => 'Futsal', 'tarif_per_jam' => 90000],
            ['nama' => 'Badminton Court A', 'jenis' => 'Badminton', 'tarif_per_jam' => 50000],
            ['nama' => 'Basket Court A', 'jenis' => 'Basket', 'tarif_per_jam' => 150000],
            ['nama' => 'Mini Soccer Court', 'jenis' => 'Mini Soccer', 'tarif_per_jam' => 250000],
            ['nama' => 'Voli Court A', 'jenis' => 'Voli', 'tarif_per_jam' => 75000],
        ];

        foreach ($fields as $field) {
            Field::firstOrCreate(['nama' => $field['nama']], $field + ['status' => 'aktif']);
        }
    }
}
