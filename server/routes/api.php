<?php

use App\Http\Controllers\Api\AdminSessionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClaimDonationController;
use App\Http\Controllers\Api\ListDonationsController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\StoreDonationController;
use App\Http\Middleware\EnsureAdminOrigin;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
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

    Route::post('/donations', StoreDonationController::class)->name('api.v1.donations.store');
    Route::get('/donations', ListDonationsController::class)->name('api.v1.donations.index');

    Route::post('/donations/{donation}/claim', ClaimDonationController::class)->name('api.v1.donations.claim');
});

Route::prefix('v1/admin')->middleware(['auth:sanctum', EnsureUserIsAdmin::class])->name('api.v1.admin.')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('me');
});

Route::prefix('v1/admin')->name('api.v1.admin.')
    ->middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class])
    ->group(function () {
        Route::post('/session', [AdminSessionController::class, 'store'])
            ->middleware([EnsureAdminOrigin::class, 'throttle:5,1'])
            ->block()
            ->name('session.store');

        Route::get('/session', [AdminSessionController::class, 'show'])
            ->middleware(['auth:admin', EnsureUserIsAdmin::class])
            ->block()
            ->name('session.show');

        Route::delete('/session', [AdminSessionController::class, 'destroy'])
            ->middleware(EnsureAdminOrigin::class)
            ->block()
            ->name('session.destroy');
    });
