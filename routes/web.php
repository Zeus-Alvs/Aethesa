<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\FavoriteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AppController::class, 'index'])->name('home');

Route::middleware('auth')->group(function (): void {
    Route::post('/favoritar/{product}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::delete('/removerFavorito/{product}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::delete('/limparFavorito', [FavoriteController::class, 'clear'])->name('favorites.clear');

    Route::post('/carrinho/{product}', [CartController::class, 'toggle'])->name('cart.toggle');
    Route::delete('/removerCarrinho/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::delete('/limparCarrinho', [CartController::class, 'clear'])->name('cart.clear');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
});
