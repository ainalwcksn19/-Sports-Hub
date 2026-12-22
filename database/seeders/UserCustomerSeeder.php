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
        User::updateOrCreate(
            ['email' => 'admin@gor.test'],
            [
                'name' => 'Admin GOR',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        // 2. Akun Pelanggan Terdaftar
        $pelanggan = User::updateOrCreate(
            ['email' => 'budi@gor.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password123'),
                'role' => 'pelanggan',
            ]
        );

        Customer::updateOrCreate(
            ['user_id' => $pelanggan->id],
            [
                'nama' => 'Budi Santoso',
                'no_hp' => '081234567890',
                'email' => 'budi@gor.test',
                'alamat' => 'Jl. Kaliurang KM 5, Yogyakarta',
                'tipe' => 'member',
            ]
        );

        // 3. Contoh Pelanggan Walk-In
        Customer::updateOrCreate(
            ['nama' => 'Andi Pratama (Walk-In)'],
            [
                'user_id' => null,
                'no_hp' => '089876543210',
                'email' => null,
                'alamat' => null,
                'tipe' => 'umum',
            ]
        );
    }
}
