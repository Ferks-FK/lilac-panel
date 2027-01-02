<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetectionController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PanelSettingsController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('locale/{locale}', fn (string $locale) => back()->withCookie(cookie()->forever('locale', $locale)))
    ->whereIn('locale', SetLocale::LOCALES)->name('locale');

// Only in a new panel, see EnsureInstalled.
Route::prefix('install')->group(function () {
    Route::get('/', [InstallController::class, 'show'])->name('install');
    Route::post('/', [InstallController::class, 'store'])->middleware('throttle:30,1,install')->name('install.store');
    Route::post('database', [InstallController::class, 'database'])->middleware('throttle:30,1,install')->name('install.database');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'password'])->name('login.password');
    Route::get('login/code', [LoginController::class, 'showCode'])->name('login.code');
    Route::post('login/code', [LoginController::class, 'code'])->name('login.code.check');
    Route::get('login/steam', [LoginController::class, 'redirect'])->name('login.steam');
    // Each answer makes the panel ask Steam.
    Route::get('login/callback', [LoginController::class, 'callback'])->middleware('throttle:20,1,steam')->name('login.callback');
});

// auth.session: a new password closes the other browsers.
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('detections', [DetectionController::class, 'index'])->name('detections.index');
    Route::inertia('detections/types', 'DetectionTypes')->name('detections.types');
    Route::get('detections/player/{player:steam_id}', [DetectionController::class, 'player'])->name('players.show');
    Route::put('detections/player/{player:steam_id}', [DetectionController::class, 'conclude'])->name('players.conclude');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('servers', [ServerController::class, 'index'])->name('servers.index');
    Route::get('servers/{server}', [DetectionController::class, 'server'])->name('servers.show');
    Route::post('servers', [ServerController::class, 'store'])->name('servers.store');
    Route::delete('servers/{server}', [ServerController::class, 'destroy'])->name('servers.destroy');
    Route::post('servers/{server}/token', [ServerController::class, 'renewToken'])->name('servers.token.renew');
    Route::delete('servers/{server}/token', [ServerController::class, 'revokeToken'])->name('servers.token.revoke');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('settings/review', [SettingsController::class, 'review'])->name('settings.review');

    Route::prefix('settings')->middleware('can:manage-panel')->group(function () {
        Route::put('demos', [PanelSettingsController::class, 'demos'])->name('settings.demos');
        Route::put('discord', [PanelSettingsController::class, 'discord'])->name('settings.discord');
        Route::put('keep', [PanelSettingsController::class, 'keep'])->name('settings.keep');
    });

    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::middleware('throttle:10,1,account')->group(function () {
        Route::put('account', [AccountController::class, 'update'])->name('account.update');
        Route::post('account/two-factor', [AccountController::class, 'startTwoFactor'])->name('account.two-factor.start');
        Route::put('account/two-factor', [AccountController::class, 'confirmTwoFactor'])->name('account.two-factor.confirm');
        Route::delete('account/two-factor/setup', [AccountController::class, 'cancelTwoFactor'])->name('account.two-factor.cancel');
        Route::delete('account/two-factor', [AccountController::class, 'stopTwoFactor'])->name('account.two-factor.stop');
    });
});
