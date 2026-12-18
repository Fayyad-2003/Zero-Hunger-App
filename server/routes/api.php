<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/health', function () {
    return response()->json(['status' => 'ok']);
})->name('api.v1.health');

Route::post('/v1/register', RegistrationController::class)->middleware('throttle:10,1')->name('api.v1.register');

Route::post('/v1/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('api.v1.login');

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.v1.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.logout');
});