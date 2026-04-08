<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\TradeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', fn() => redirect()->route('dashboard'))->name('home');
Route::get('/contact', [ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
Route::get('/whatsapp', [ContactController::class, 'whatsapp'])->name('whatsapp');

// Protected routes (require authentication and email verification)
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/sync', [DashboardController::class, 'sync'])->name('dashboard.sync');
    Route::get('/api/stats', [DashboardController::class, 'apiStats'])->name('api.stats');

    // Trades
    Route::prefix('/trades')->name('trades.')->group(function () {
        Route::get('/', [TradeController::class, 'index'])->name('index');
        Route::get('/{trade}', [TradeController::class, 'show'])->name('show');
        Route::get('/export/csv', [TradeController::class, 'exportCsv'])->name('export');
    });

    // Broker Integration
    Route::prefix('/broker')->name('broker.')->group(function () {
        Route::get('/settings', [BrokerController::class, 'index'])->name('settings');
        Route::post('/connect', [BrokerController::class, 'connect'])->name('connect');
        Route::post('/disconnect', [BrokerController::class, 'disconnect'])->name('disconnect');
    });

    // User Profile (Breeze)
    Route::prefix('/profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
    });
});

// Authentication routes (Breeze)
require __DIR__ . '/auth.php';
