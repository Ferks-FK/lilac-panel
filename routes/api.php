<?php

use App\Http\Controllers\Api\EventController;
use App\Http\Middleware\AuthenticateServer;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:600,1', AuthenticateServer::class])->group(function () {
    Route::get('ping', [EventController::class, 'ping'])->name('api.ping');
    Route::post('events', [EventController::class, 'store'])->name('api.events.store');
});
