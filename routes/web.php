<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check() && auth()->user()->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('fields.index');
});

// Autentikasi Publik (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.post');
});

// Logout (butuh autentikasi)
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Fase 2: Profil Pelanggan
Route::middleware(['auth', 'role:pelanggan'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/profile', [\App\Http\Controllers\Customer\ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [\App\Http\Controllers\Customer\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/password', [\App\Http\Controllers\Customer\ProfileController::class, 'updatePassword'])->name('password.update');
});

// Fase 3: CRUD Data Pelanggan Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('customers', \App\Http\Controllers\Admin\CustomerController::class)->except(['show']);
});

// ============================================================================
// PLACEHOLDER NAVIGASI — ganti dengan controller asli Anggota 1 / Anggota 2 / Anggota 3 / Anggota 4
// Route berikut ditambahkan sementara agar tautan navbar tidak mengarah ke 404.
// ============================================================================
Route::middleware(['auth'])->group(function () {

    // Halaman utama user (Anggota 1) — redirect sesuai role
    Route::get('/home', function () {
        if (auth()->user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('fields.index');
    })->name('home');

    // Redirect /dashboard sesuai role (tidak ada lagi 404)
    Route::get('/dashboard', function () {
        if (auth()->user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('fields.index');
    })->name('dashboard');

    // Menu user: Reservasi Saya (Anggota 4)
    // (fields.index dipindahkan ke publik di bawah group auth)

    Route::middleware(['role:pelanggan'])->get('/reservations', function () {
        return view('placeholders.coming-soon', [
            'module' => 'Reservasi Saya',
            'detail' => 'Riwayat dan pengelolaan reservasi lapangan pribadi.',
        ]);
    })->name('reservations.index');

    // Menu admin (Anggota 3)
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Dashboard Admin',
                'detail' => 'Ringkasan statistik sistem reservasi lapangan.',
            ]);
        })->name('dashboard');

        Route::get('/fields', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Kelola Lapangan',
                'detail' => 'Manajemen data lapangan olahraga.',
            ]);
        })->name('fields.index');

        Route::get('/equipments', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Kelola Peralatan',
                'detail' => 'Manajemen data peralatan pendukung lapangan.',
            ]);
        })->name('equipments.index');

        Route::get('/reservations', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Data Reservasi',
                'detail' => 'Data seluruh reservasi di sistem.',
            ]);
        })->name('reservations.index');

        Route::get('/payments', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Pembayaran',
                'detail' => 'Data pembayaran reservasi.',
            ]);
        })->name('payments.index');
    });
});

// Menu user: Lapangan (Anggota 2) — publik (guest maupun pelanggan)
Route::get('/fields', function () {
    return view('placeholders.coming-soon', [
        'module' => 'Lapangan',
        'detail' => 'Katalog dan jadwal lapangan olahraga (jadwal & peralatan disatukan di sini).',
    ]);
})->name('fields.index');

// PLACEHOLDER NAVIGASI — ganti dengan halaman Lokasi & Kontak asli
Route::view('/lokasi-kontak', 'placeholders.coming-soon', [
    'title' => 'Lokasi & Kontak · Sports Hub',
    'layout' => 'layouts.app',
    // Salin & sesuaikan key tambahan (misal 'heading' / 'module' / 'description')
    // agar sama persis dengan blok route fields.index di atasnya
])->name('contact');// ============================================================================
