<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show()
    {
        $user    = Auth::user();
        $customer = $user->customer;

        return view('customer.profile', compact('user', 'customer'));
    }

    public function update(Request $request)
    {
        $user      = Auth::user();
        $customer  = $user->customer;

        $request->validate([
            'nama'   => 'required|string|max:100',
            'no_hp'  => 'required|string|max:20|unique:customers,no_hp,' . $customer->id,
            'email'  => 'required|string|email|max:150|unique:users,email,' . $user->id,
            'alamat' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request, $user, $customer) {
                $customer->update([
                    'nama'   => $request->nama,
                    'no_hp'  => $request->no_hp,
                    'email'  => $request->email,
                    'alamat' => $request->alamat,
                ]);

                $user->update([
                    'name'  => $request->nama,
                    'email' => $request->email,
                ]);
            });
        } catch (QueryException $e) {
            return back()
                ->withErrors(['email' => 'Email atau nomor handphone sudah digunakan oleh akun lain.'])
                ->onlyInput('nama', 'no_hp', 'email', 'alamat');
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password'      => 'required',
            'password'              => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string|min:8',
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }
}