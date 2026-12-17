<?php

use App\Http\Controllers\Api\FieldController;
use Illuminate\Support\Facades\Route;

Route::get('/fields', [FieldController::class, 'index'])->name('api.fields.index');
Route::get('/fields/{field}/slots', [FieldController::class, 'slots'])->name('api.fields.slots');
