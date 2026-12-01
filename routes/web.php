<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\HomeController;
use App\Livewire\Crm;
use App\Livewire\Portal;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

// SMS verification after the password (see config/mfa.php)
Route::middleware('auth')->group(function () {
    Route::get('/verify', [MfaController::class, 'show'])->name('mfa.show');
    Route::post('/verify', [MfaController::class, 'verify'])->name('mfa.verify')->middleware('throttle:10,1');
    Route::post('/verify/resend', [MfaController::class, 'resend'])->name('mfa.resend')->middleware('throttle:5,1');
});

Route::middleware(['auth', 'mfa'])->group(function () {
    Route::get('/', HomeController::class)->name('home');

    // ---- Studio CRM (admin + front desk) -----------------------------------
    Route::middleware('crm')->name('crm.')->group(function () {
        Route::get('/dashboard', Crm\Dashboard::class)->name('dashboard');
        Route::get('/artists', Crm\Artists\Index::class)->name('artists.index');
        Route::get('/artists/{artist}', Crm\Artists\Edit::class)->name('artists.edit');

        Route::middleware('role:admin')->group(function () {
            Route::get('/users', Crm\Users\Index::class)->name('users.index');
            Route::get('/settings', Crm\Settings\Index::class)->name('settings.index');
        });
    });

    // ---- Artist app ---------------------------------------------------------
    Route::prefix('portal')->middleware('portal')->name('portal.')->group(function () {
        Route::get('/', Portal\MyDiary::class)->name('diary');
    });
});
