<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Install\InstallController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsureNotInstalled;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureNotInstalled::class)->group(function () {
    Route::get('/install', [InstallController::class, 'show'])->name('install.show');
    Route::post('/install', [InstallController::class, 'store'])->name('install.store');
});

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/quote', [HomeController::class, 'quote'])->name('quote');
Route::post('/orders', [HomeController::class, 'order'])->name('orders.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/account', [AuthController::class, 'account'])->name('account');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::get('/blog', [SiteController::class, 'blog'])->name('blog.index');
Route::get('/blog/{post:slug}', [SiteController::class, 'blogShow'])->name('blog.show');
Route::get('/about', [SiteController::class, 'about'])->name('about');
Route::get('/p/{page:slug}', [SiteController::class, 'page'])->name('pages.show');

Route::get('/chat/messages', [ChatController::class, 'index'])->middleware('throttle:30,1')->name('chat.index');
Route::post('/chat/messages', [ChatController::class, 'store'])->middleware('throttle:12,1')->name('chat.store');
