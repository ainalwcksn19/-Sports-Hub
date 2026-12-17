<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name'                 => 'required|string|max:100',
            'no_hp'                => 'required|string|max:20|unique:customers,no_hp',
            'email'                => 'required|string|email|max:150|unique:users,email',
            'alamat'               => 'nullable|string',
            'password'             => 'required|string|min:8|confirmed',
            'password_confirmation'=> 'required|string|min:8',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $user = User::create([
                    'name'     => $request->name,
                    'email'    => $request->email,
                    'password' => Hash::make($request->password),
                    'role'     => 'pelanggan',
                ]);

                Customer::create([
                    'user_id' => $user->id,
                    'nama'    => $request->name,
                    'no_hp'   => $request->no_hp,
                    'email'   => $request->email,
                    'alamat'  => $request->alamat,
                    'tipe'    => 'umum',
                ]);
            });
        } catch (QueryException $e) {
            return back()
                ->withErrors(['email' => 'Email atau nomor handphone sudah terdaftar.'])
                ->onlyInput('name', 'no_hp', 'email', 'alamat');
        }

        Auth::login($request->user() ?? User::where('email', $request->email)->first());

        return redirect()->intended(route('fields.index'));
    }
}