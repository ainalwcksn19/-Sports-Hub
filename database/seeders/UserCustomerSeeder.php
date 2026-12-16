<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserCustomerSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin
        User::create([
            'name' => 'Admin GOR',
            'email' => 'admin@gor.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        // 2. Akun Pelanggan Terdaftar
        $pelanggan = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gor.test',
            'password' => Hash::make('password123'),
            'role' => 'pelanggan',
        ]);

        Customer::create([
            'user_id' => $pelanggan->id,
            'nama' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'email' => 'budi@gor.test',
            'alamat' => 'Jl. Kaliurang KM 5, Yogyakarta',
            'tipe' => 'member',
        ]);

        // 3. Contoh Pelanggan Walk-In (Tanpa Akun)
        Customer::create([
            'user_id' => null,
            'nama' => 'Andi Pratama (Walk-In)',
            'no_hp' => '089876543210',
            'email' => null,
            'alamat' => null,
            'tipe' => 'umum',
        ]);
    }
}