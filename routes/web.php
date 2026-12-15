<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SecondFactorController;
use App\Http\Controllers\PhoneController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});

Route::middleware('auth')->prefix('second-factor')->name('second-factor.')->group(function () {
    Route::get('/', [SecondFactorController::class, 'choose'])->name('choose');
    Route::post('/send', [SecondFactorController::class, 'send'])->middleware('throttle:6,1')->name('send');
    Route::get('/verify', [SecondFactorController::class, 'verifyForm'])->name('verify');
    Route::post('/verify', [SecondFactorController::class, 'verify'])->middleware('throttle:10,1')->name('check');
});

Route::middleware(['auth', 'password.confirm'])->prefix('user/phone')->name('phone.')->group(function () {
    Route::get('/', [PhoneController::class, 'show'])->name('show');
    Route::post('/send', [PhoneController::class, 'send'])->middleware('throttle:3,1')->name('send');
    Route::post('/verify', [PhoneController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
});