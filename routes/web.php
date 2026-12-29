<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\BookingController as Orders;
use App\Http\Controllers\CatalogController as Catalog;
use App\Http\Controllers\ManagementController as Manage;
use App\Http\Controllers\DashboardController as Dashboard;
use App\Http\Controllers\SettingsController as Settings;
use Illuminate\Support\Facades\Route;

Route::get('/', [Catalog::class, 'index'])->name('home');
Route::get('/kos', [Catalog::class, 'index'])->name('search');
Route::get('/kos/{property}', [Catalog::class, 'show'])->name('detail');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [Account::class, 'form'])->name('login');
    Route::view('/daftar', 'auth', ['register' => true])->name('register');
    Route::post('/masuk', [Account::class, 'login'])->middleware('throttle:10,1');
    Route::post('/daftar', [Account::class, 'register'])->middleware('throttle:10,1');
});
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [Account::class, 'logout']);
    Route::match(['get', 'post'], '/profil', [Account::class, 'profile']);
    Route::get('/notifikasi', [Account::class, 'alerts']);
    Route::get('/dashboard', [Dashboard::class, 'dashboard']);
    Route::middleware('role:student')->group(function () {
        Route::get('/favorit', [Catalog::class, 'index'])->name('favorites');
        Route::post('/favorit/{property}', [Catalog::class, 'favorite']);
        Route::get('/pesanan', [Orders::class, 'index']);
        Route::post('/pesanan', [Orders::class, 'store']);
        Route::get('/pesanan/{booking}', [Orders::class, 'show']);
        Route::post('/pesanan/{booking}', [Orders::class, 'pay'])->middleware('throttle:15,1');
    });
    Route::prefix('kelola')->middleware('role:owner,admin')->group(function () {
        Route::get('kos', [Manage::class, 'index']);
        Route::match(['get', 'post'], 'kos/baru', [Manage::class, 'edit']);
        Route::match(['get', 'post'], 'kos/{property}', [Manage::class, 'edit']);
        Route::delete('kos/{property}', [Manage::class, 'delete']);
        Route::match(['post', 'delete'], 'kos/{property}/kamar/{room?}', [Manage::class, 'room']);
        Route::get('transaksi', [Dashboard::class, 'transactions']);
    });
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::post('verifikasi/{property}', [Manage::class, 'review']);
        Route::get('pengguna', [Account::class, 'users']);
        Route::match(['get', 'post'], 'pengguna/baru', [Account::class, 'edit']);
        Route::match(['get', 'post'], 'pengguna/{user}', [Account::class, 'edit']);
        Route::delete('pengguna/{user}', [Account::class, 'delete']);
        Route::match(['get', 'post'], 'pengaturan', [Settings::class, 'settings']);
        Route::match(['post', 'delete'],'fasilitas/{facility?}',[Settings::class, 'facility']);
    });
});
