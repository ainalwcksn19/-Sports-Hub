<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login', [
            'hasIntended' => session()->has('url.intended'),
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email|max:150|exists:users,email',
            'password' => 'required|min:8',
        ]);

        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Email atau password yang Anda masukkan salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->role === 'admin') {
            if (Route::has('admin.dashboard')) {
                return redirect()->route('admin.dashboard');
            }

            if (Route::has('admin.customers.index')) {
                return redirect()->route('admin.customers.index');
            }

            return redirect(url('/'));
        }

        return redirect()->intended(url('/'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(url('/'));
    }
}