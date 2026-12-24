<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicInvoiceController;
use Illuminate\Support\Facades\Route;

Route::get('/i/{token}',[PublicInvoiceController::class,'show'])->middleware('throttle:30,1')->name('invoices.public');
Route::get('/', fn() => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('/login',[AuthController::class,'showLogin'])->name('login');
    Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1');
    Route::get('/register',[AuthController::class,'showRegister'])->name('register');
    Route::post('/register',[AuthController::class,'register'])->middleware('throttle:5,1');
    Route::get('/forgot-password',[AuthController::class,'showForgot'])->name('password.request');
    Route::post('/forgot-password',[AuthController::class,'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}',[AuthController::class,'showReset'])->name('password.reset');
    Route::post('/reset-password',[AuthController::class,'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout',[AuthController::class,'logout'])->name('logout');
    Route::get('/dashboard',DashboardController::class)->name('dashboard');
    Route::get('/profile',[ProfileController::class,'edit'])->name('profile.edit');
    Route::put('/profile',[ProfileController::class,'update'])->name('profile.update');
    Route::resource('customers',CustomerController::class);
    Route::resource('invoices',InvoiceController::class);
    Route::post('/invoices/{invoice}/mark-sent',[InvoiceController::class,'markSent'])->name('invoices.mark-sent');
    Route::get('/invoices/{invoice}/print',[InvoiceController::class,'print'])->name('invoices.print');
    Route::post('/invoices/{invoice}/payments',[PaymentController::class,'store'])->name('payments.store');
});
