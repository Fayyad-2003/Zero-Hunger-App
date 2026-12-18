<?php

use App\Http\Controllers\Api\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/health', function () {
    return response()->json(['status' => 'ok']);
})->name('api.v1.health');

Route::post('/v1/register', RegistrationController::class)->middleware('throttle:10,1')->name('api.v1.register');
