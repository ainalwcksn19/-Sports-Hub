<?php

use Illuminate\Support\Facades\Route;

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
| Halaman yang dapat diakses tanpa harus login.
| Meliputi beranda, katalog, dan detail lapangan.
|--------------------------------------------------------------------------
*/

Route::get('/', [FieldController::class, 'home'])
    ->name('landing');

Route::get('/fields', [FieldController::class, 'index'])
    ->name('fields.index');

Route::get('/fields/{field}', [FieldController::class, 'show'])
    ->name('fields.show');

// Redirect halaman home menuju beranda
Route::get('/home', function () {
    return redirect()->route('landing');
})->name('home');

// Halaman lokasi dan kontak (sementara)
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
| Middleware guest memastikan halaman login dan register hanya dapat
| diakses oleh pengguna yang belum login.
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

// Logout pengguna yang telah login
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| Route Dashboard Pengguna
|--------------------------------------------------------------------------
| Mengarahkan pengguna ke halaman yang sesuai berdasarkan role.
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {

    // Admin diarahkan ke dashboard admin
    if (auth()->user()->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    // Pelanggan diarahkan ke katalog lapangan
    return redirect()->route('fields.index');
})->middleware('auth')->name('dashboard');


/*
|--------------------------------------------------------------------------
| Route Profil Pelanggan
|--------------------------------------------------------------------------
| Hanya dapat diakses oleh pengguna yang telah login dan memiliki
| role pelanggan.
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

        // Memperbarui password pelanggan
        Route::put('/password', [ProfileController::class, 'updatePassword'])
            ->name('password.update');
    });


/*
|--------------------------------------------------------------------------
| Route Reservasi Pelanggan
|--------------------------------------------------------------------------
| Halaman riwayat dan pengelolaan reservasi milik pelanggan.
| Masih menggunakan placeholder karena modul reservasi belum selesai.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:pelanggan'])->group(function () {

    // Halaman Reservasi Saya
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
| Seluruh route dalam group ini hanya dapat diakses oleh pengguna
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

        /*
        |--------------------------------------------------------------------------
        | Dashboard Admin
        |--------------------------------------------------------------------------
        | Masih menggunakan placeholder.
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Dashboard Admin',
                'detail' => 'Ringkasan statistik sistem reservasi lapangan.',
            ]);
        })->name('dashboard');


        /*
        |--------------------------------------------------------------------------
        | CRUD Pelanggan
        |--------------------------------------------------------------------------
        | Mengelola data pelanggan yang sudah terdaftar maupun walk-in.
        | Method show belum digunakan karena belum diimplementasikan.
        |--------------------------------------------------------------------------
        */

        Route::resource('customers', CustomerController::class)
            ->except(['show']);


        /*
        |--------------------------------------------------------------------------
        | CRUD Lapangan
        |--------------------------------------------------------------------------
        | Mengelola data lapangan, meliputi index, create, store,
        | show, edit, update, dan destroy.
        |--------------------------------------------------------------------------
        */

        Route::resource('fields', AdminFieldController::class);


        /*
        |--------------------------------------------------------------------------
        | Modul Peralatan
        |--------------------------------------------------------------------------
        | Placeholder untuk modul peralatan yang dikerjakan anggota lain.
        |--------------------------------------------------------------------------
        */

        Route::get('/equipments', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Kelola Peralatan',
                'detail' => 'Manajemen data peralatan pendukung lapangan.',
            ]);
        })->name('equipments.index');


        /*
        |--------------------------------------------------------------------------
        | Modul Reservasi
        |--------------------------------------------------------------------------
        | Placeholder untuk pengelolaan reservasi oleh admin.
        |--------------------------------------------------------------------------
        */

        Route::get('/reservations', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Data Reservasi',
                'detail' => 'Data seluruh reservasi di sistem.',
            ]);
        })->name('reservations.index');


        /*
        |--------------------------------------------------------------------------
        | Modul Pembayaran
        |--------------------------------------------------------------------------
        | Placeholder untuk pemantauan transaksi pembayaran oleh admin.
        |--------------------------------------------------------------------------
        */

        Route::get('/payments', function () {
            return view('placeholders.coming-soon', [
                'layout' => 'layouts.admin',
                'module' => 'Pembayaran',
                'detail' => 'Data pembayaran reservasi.',
            ]);
        })->name('payments.index');
    });
