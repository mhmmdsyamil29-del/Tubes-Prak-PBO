<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\Gate\CheckInController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\TicketController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [EventController::class, 'index'])->name('home');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1,login')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1,register')->name('register.store');
});

// Pengguna yang sudah login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/events/{event:slug}/orders', [OrderController::class, 'store'])
        ->middleware('throttle:10,1')->name('orders.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/proof', [OrderController::class, 'uploadProof'])->name('orders.proof.store');
    Route::get('/orders/{order}/proof', [OrderController::class, 'showProof'])->name('orders.proof.show');

    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
});

// Admin
Route::middleware(['auth', EnsureRole::class.':admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('events', Admin\EventController::class)->except('show');

        Route::post('/events/{event}/categories', [Admin\TicketCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [Admin\TicketCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [Admin\TicketCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/approve', [Admin\OrderController::class, 'approve'])->name('orders.approve');
        Route::post('/orders/{order}/reject', [Admin\OrderController::class, 'reject'])->name('orders.reject');

        Route::get('/reports/sales.csv', [Admin\ReportController::class, 'sales'])->name('reports.sales');
    });

// Gate check-in (admin & petugas)
Route::middleware(['auth', EnsureRole::class.':admin,petugas'])
    ->prefix('gate')
    ->name('gate.')
    ->group(function () {
        Route::get('/', [CheckInController::class, 'index'])->name('index');
        Route::post('/check-in', [CheckInController::class, 'store'])->name('check-in');
    });
