<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    // Menampilkan halaman login
    public function showLoginForm()
    {
        return view('auth.login', [
            'hasIntended' => session()->has('url.intended'),
        ]);
    }

    // Memproses autentikasi pengguna
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:150|exists:users,email',
            'password' => 'required|min:8',
        ]);

        $credentials = $request->only(
            'email',
            'password'
        );

        // Memeriksa kesesuaian email dan password
        if (!Auth::attempt($credentials)) {
            return back()
                ->withErrors([
                    'email' => 'Email atau password yang Anda masukkan salah.',
                ])
                ->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();

        // Memastikan akun pelanggan memiliki data pelanggan
        if (
            $user->role === 'pelanggan' &&
            !$user->customer()->exists()
        ) {

            Auth::logout();

            $request->session()->invalidate();

            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Data pelanggan tidak ditemukan. Silakan hubungi pengelola.',
                ])
                ->withInput(
                    $request->only('email')
                );
        }

        // Memperbarui sesi setelah login berhasil
        $request->session()->regenerate();

        // Mengarahkan admin menuju dashboard
        if ($user->isAdmin()) {
            return redirect()
                ->route('admin.dashboard');
        }

        // Mengarahkan pelanggan menuju halaman tujuan
        return redirect()
            ->intended(
                route('fields.index')
            );
    }

    // Mengakhiri sesi pengguna
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect(url('/'));
    }
}
