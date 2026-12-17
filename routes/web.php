<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Model pengguna
use App\Models\User;

// Controller autentikasi
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;

// Controller pelanggan
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Admin\CustomerController;

// Controller lapangan
use App\Http\Controllers\FieldController;
use App\Http\Controllers\Admin\FieldController as AdminFieldController;


/*
|--------------------------------------------------------------------------
| Route Publik
|--------------------------------------------------------------------------
| Halaman yang dapat diakses tanpa melakukan login.
|--------------------------------------------------------------------------
*/

// Halaman beranda
Route::get('/', [FieldController::class, 'home'])
    ->name('landing');

// Katalog lapangan
Route::get('/fields', [FieldController::class, 'index'])
    ->name('fields.index');

// Detail lapangan dan ketersediaan jadwal
Route::get('/fields/{field}', [FieldController::class, 'show'])
    ->name('fields.show');

// Redirect menuju halaman utama
Route::get('/home', function () {
    return redirect()->route('landing');
})->name('home');

// Halaman lokasi dan kontak sementara
Route::view('/lokasi-kontak', 'placeholders.coming-soon', [
    'layout' => 'layouts.app',
    'title' => 'Lokasi & Kontak · Sports Hub',
    'module' => 'Lokasi & Kontak',
    'detail' => 'Informasi lokasi dan kontak pengelola lapangan.',
])->name('contact');


/*
|--------------------------------------------------------------------------
| Route Autentikasi
|--------------------------------------------------------------------------
| Halaman login dan register hanya dapat diakses oleh pengguna
| yang belum login.
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    // Menampilkan halaman login
    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    // Memproses login
    Route::post('/login', [LoginController::class, 'login'])
        ->name('login.post');

    // Menampilkan halaman register
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])
        ->name('register');

    // Memproses registrasi pelanggan
    Route::post('/register', [RegisterController::class, 'register'])
        ->name('register.post');
});

// Logout pengguna
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| Route Dashboard Pengguna
|--------------------------------------------------------------------------
| Mengarahkan pengguna ke halaman sesuai dengan role masing-masing.
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {

    // Mengambil pengguna yang sedang login
    $user = Auth::user();

    // Mengarahkan admin ke dashboard admin
    if ($user instanceof User && $user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    // Mengarahkan pelanggan ke katalog lapangan
    return redirect()->route('fields.index');
})->middleware('auth')->name('dashboard');


/*
|--------------------------------------------------------------------------
| Route Profil Pelanggan
|--------------------------------------------------------------------------
| Hanya dapat diakses oleh pengguna dengan role pelanggan.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:pelanggan'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {

        // Menampilkan profil pelanggan
        Route::get('/profile', [ProfileController::class, 'show'])
            ->name('profile');

        // Memperbarui data profil pelanggan
        Route::put('/profile', [ProfileController::class, 'update'])
            ->name('profile.update');

        // Mengubah password pelanggan
        Route::put('/password', [ProfileController::class, 'updatePassword'])
            ->name('password.update');
    });


/*
|--------------------------------------------------------------------------
| Route Reservasi Pelanggan
|--------------------------------------------------------------------------
| Halaman riwayat reservasi milik pelanggan.
| Sementara menggunakan placeholder.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:pelanggan'])->group(function () {

    // Menampilkan halaman reservasi pelanggan
    Route::get('/reservations', function () {
        return view('placeholders.coming-soon', [
            'module' => 'Reservasi Saya',
            'detail' => 'Riwayat dan pengelolaan reservasi lapangan pribadi.',
        ]);
    })->name('reservations.index');
});


/*
|--------------------------------------------------------------------------
| Route Admin
|--------------------------------------------------------------------------
| Seluruh halaman admin hanya dapat diakses oleh pengguna
| yang telah login dan memiliki role admin.
|
| Prefix URL  : /admin
| Prefix nama : admin.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard admin
        Route::get('/dashboard', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Dashboard Admin',
                'detail' => 'Ringkasan statistik sistem reservasi lapangan.',
            ]);
        })->name('dashboard');


        // CRUD pelanggan
        Route::resource('customers', CustomerController::class)
            ->except(['show']);


        // CRUD lapangan
        Route::resource('fields', AdminFieldController::class);


        // Placeholder modul peralatan
        Route::get('/equipments', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Kelola Peralatan',
                'detail' => 'Manajemen data peralatan pendukung lapangan.',
            ]);
        })->name('equipments.index');


        // Placeholder modul reservasi
        Route::get('/reservations', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Data Reservasi',
                'detail' => 'Data seluruh reservasi di sistem.',
            ]);
        })->name('reservations.index');


        // Placeholder modul pembayaran
        Route::get('/payments', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Pembayaran',
                'detail' => 'Data pembayaran reservasi.',
            ]);
        })->name('payments.index');
    });
