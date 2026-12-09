<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BrandLogoController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return redirect()->route(
        Auth::user()->isAdmin() ? 'admin.dashboard' : 'client.dashboard'
    );
})->name('home');

Route::get('/brand/logo', BrandLogoController::class)->name('brand.logo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

require __DIR__.'/admin.php';
require __DIR__.'/client.php';
