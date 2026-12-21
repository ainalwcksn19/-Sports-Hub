<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    // Memastikan pengguna memiliki data pelanggan
    private function customerFor(User $user): Customer
    {
        $customer = $user->customer;

        if (!$customer) {
            abort(
                403,
                'Data pelanggan tidak ditemukan. Silakan hubungi pengelola.'
            );
        }

        return $customer;
    }

    // Menampilkan halaman profil pelanggan
    public function show()
    {
        /** @var User $user */
        $user = Auth::user();

        $customer = $this->customerFor($user);

        return view(
            'customer.profile',
            compact('user', 'customer')
        );
    }

    // Memperbarui data profil pelanggan
    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $customer = $this->customerFor($user);

        // Memvalidasi perubahan data profil
        $request->validate([
            'nama' => 'required|string|max:100',

            'no_hp' => [
                'required',
                'string',
                'max:20',
                Rule::unique('customers', 'no_hp')
                    ->ignore($customer->id),
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')
                    ->ignore($user->id),
                Rule::unique('customers', 'email')
                    ->ignore($customer->id),
            ],

            'alamat' => 'nullable|string',
        ]);

        try {

            // Menyelaraskan informasi pelanggan dan akun pengguna
            DB::transaction(function () use (
                $request,
                $user,
                $customer
            ) {

                $customer->update([
                    'nama' => $request->nama,
                    'no_hp' => $request->no_hp,
                    'email' => $request->email,
                    'alamat' => $request->alamat,
                ]);

                $user->update([
                    'name' => $request->nama,
                    'email' => $request->email,
                ]);
            });
        } catch (QueryException $e) {

            return back()
                ->withErrors([
                    'email' => 'Email atau nomor handphone sudah digunakan oleh akun lain.',
                ])
                ->onlyInput(
                    'nama',
                    'no_hp',
                    'email',
                    'alamat'
                );
        }

        return back()->with(
            'success',
            'Profil berhasil diperbarui.'
        );
    }

    // Mengubah password pengguna
    public function updatePassword(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $this->customerFor($user);

        // Memvalidasi password lama dan password baru
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string|min:8',
        ]);

        // Memeriksa kesesuaian password lama
        if (!Hash::check(
            $request->current_password,
            $user->password
        )) {
            return back()->withErrors([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        // Menyimpan password baru
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with(
            'success',
            'Kata sandi berhasil diubah.'
        );
    }
}
