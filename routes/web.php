<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetectionController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('locale/{locale}', fn (string $locale) => back()->withCookie(cookie()->forever('locale', $locale)))
    ->whereIn('locale', SetLocale::LOCALES)->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'password'])->name('login.password');
    Route::post('setup', [LoginController::class, 'setup'])->name('setup');
    Route::get('login/steam', [LoginController::class, 'redirect'])->name('login.steam');
    // Each answer makes the panel ask Steam.
    Route::get('login/callback', [LoginController::class, 'callback'])->middleware('throttle:20,1,steam')->name('login.callback');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('detections', [DetectionController::class, 'index'])->name('detections.index');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('servers', [ServerController::class, 'index'])->name('servers.index');
    Route::get('servers/{server}', [DetectionController::class, 'server'])->name('servers.show');
    Route::post('servers', [ServerController::class, 'store'])->name('servers.store');
    Route::delete('servers/{server}', [ServerController::class, 'destroy'])->name('servers.destroy');
    Route::post('servers/{server}/token', [ServerController::class, 'renewToken'])->name('servers.token.renew');
    Route::delete('servers/{server}/token', [ServerController::class, 'revokeToken'])->name('servers.token.revoke');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
});
