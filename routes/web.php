<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Model
use App\Models\User;

// Controller autentikasi
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;

// Controller pelanggan
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Customer\BookingController;

// Controller lapangan
use App\Http\Controllers\FieldController;
use App\Http\Controllers\Admin\FieldController as AdminFieldController;

// Controller reservasi
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\ReservationController as CustomerReservationController;
// Controller pembayaran admin
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;

// Controller EquipmentController
use App\Http\Controllers\Admin\EquipmentController;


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

// Halaman lokasi dan kontak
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
| Login dan registrasi hanya dapat diakses oleh pengguna
| yang belum melakukan login.
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    // Menampilkan halaman login
    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    // Memproses login
    Route::post('/login', [LoginController::class, 'login'])
        ->name('login.post');

    // Menampilkan halaman registrasi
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
| Mengarahkan pengguna sesuai dengan role masing-masing.
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {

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

        // Memperbarui profil pelanggan
        Route::put('/profile', [ProfileController::class, 'update'])
            ->name('profile.update');

        // Mengubah password pelanggan
        Route::put('/password', [ProfileController::class, 'updatePassword'])
            ->name('password.update');
    });


/*
|--------------------------------------------------------------------------
| Route Booking dan Reservasi Pelanggan
|--------------------------------------------------------------------------
| Hanya dapat diakses oleh pengguna dengan role pelanggan.
*/

Route::middleware(['auth', 'role:pelanggan'])
    ->group(function () {

        // Menampilkan form booking berdasarkan lapangan
        Route::get(
            '/fields/{field}/booking',
            [BookingController::class, 'create']
        )->name('booking.create');

        // Menyimpan reservasi online pelanggan
        Route::post(
            '/fields/{field}/booking',
            [BookingController::class, 'store']
        )->name('booking.store');

        // Menampilkan detail reservasi
        Route::get(
            '/booking/{reservation}',
            [BookingController::class, 'show']
        )->name('booking.show');

        // Membuat atau mengambil Snap Token pembayaran
        Route::post(
            '/booking/{reservation}/pay',
            [PaymentController::class, 'start']
        )->middleware('throttle:10,1')
            ->name('booking.pay');

        // Memeriksa status pembayaran pelanggan
        Route::post(
            '/booking/{reservation}/payment-status',
            [PaymentController::class, 'check']
        )->middleware('throttle:10,1')
            ->name('booking.payment-status');

        // Menampilkan riwayat reservasi pelanggan
        Route::get(
            '/reservations',
            [CustomerReservationController::class, 'index']
        )->name('reservations.index');

        // Membatalkan reservasi online yang belum dibayar
        Route::post(
            '/reservations/{reservation}/cancel',
            [CustomerReservationController::class, 'cancel']
        )->middleware('throttle:10,1')
            ->name('reservations.cancel');
    });

/*
|--------------------------------------------------------------------------
| Route Admin
|--------------------------------------------------------------------------
| Seluruh halaman admin hanya dapat diakses oleh pengguna
| yang sudah login dan memiliki role admin.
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


        // CRUD reservasi
        Route::resource('reservations', ReservationController::class)
            ->except(['show']);


        // Placeholder modul peralatan
        // CRUD peralatan
        Route::resource('peralatan', EquipmentController::class)
            ->parameters(['peralatan' => 'equipment'])
            ->names('equipments')
            ->except(['show']);


        // Menampilkan daftar transaksi pembayaran
        Route::get(
            '/payments',
            [AdminPaymentController::class, 'index']
        )->name('payments.index');

        // Menampilkan detail transaksi pembayaran
        Route::get(
            '/payments/{payment}',
            [AdminPaymentController::class, 'show']
        )->name('payments.show');

        // Memeriksa status pembayaran melalui Midtrans
        Route::post(
            '/payments/{payment}/check',
            [AdminPaymentController::class, 'check']
        )->middleware('throttle:10,1')
            ->name('payments.check');
    });
