<?php

use App\Http\Controllers\Api\FieldController;
use App\Http\Controllers\Webhook\MidtransController;
use Illuminate\Support\Facades\Route;

// API katalog lapangan
Route::get('/fields', [FieldController::class, 'index'])
  ->name('api.fields.index');

// API ketersediaan jadwal lapangan
Route::get('/fields/{field}/slots', [FieldController::class, 'slots'])
  ->name('api.fields.slots');

// Menerima pemberitahuan pembayaran dari Midtrans
Route::post('/midtrans/notification', MidtransController::class)
  ->name('midtrans.notification');
