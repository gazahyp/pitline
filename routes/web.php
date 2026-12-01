<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/', [BookingController::class, 'home'])->name('home');
Route::get('/shops/{shop}/slots', [BookingController::class, 'slots']);

// ---------- Login pengguna ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
    Route::get('/auth/google', [AuthController::class, 'googleRedirect'])->name('google');
    Route::get('/auth/google/callback', [AuthController::class, 'googleCallback']);
});

Route::middleware('auth')->group(function () {
    Route::get('/akun', [BookingController::class, 'mine'])->name('account');
    Route::get('/bookings/{booking}/tiket', [BookingController::class, 'ticket'])->name('bookings.ticket');
    Route::get('/bookings/{booking}/bayar', [BookingController::class, 'payShow'])->name('bookings.pay');
    Route::post('/bookings/{booking}/bayar', [BookingController::class, 'payConfirm'])->name('bookings.pay.confirm');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::patch('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// ---------- Admin ----------
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('shops', Admin\ShopController::class)->except('show');
    Route::get('bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::patch('bookings/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
    Route::delete('bookings/{booking}', [Admin\BookingController::class, 'destroy'])->name('bookings.destroy');
    Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::patch('users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [Admin\NotificationController::class, 'markAllRead'])->name('notifications.read');
    Route::post('notifications/{notification}/read', [Admin\NotificationController::class, 'markRead'])->name('notifications.readOne');
});
