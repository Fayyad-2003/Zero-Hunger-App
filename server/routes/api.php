<?php

use App\Http\Controllers\Api\Admin\AdminSessionController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\RegistrationController;
use App\Http\Controllers\Api\Claims\CancelClaimController;
use App\Http\Controllers\Api\Claims\ClaimDonationController;
use App\Http\Controllers\Api\Claims\ConfirmDeliveryController;
use App\Http\Controllers\Api\Claims\ConfirmPickupController;
use App\Http\Controllers\Api\Claims\ListClaimsController;
use App\Http\Controllers\Api\Claims\ShowPickupCodeController;
use App\Http\Controllers\Api\Donations\CancelDonationController;
use App\Http\Controllers\Api\Donations\ListDonationsController;
use App\Http\Controllers\Api\Donations\ListMyDonationsController;
use App\Http\Controllers\Api\Donations\ShowDonationController;
use App\Http\Controllers\Api\Donations\StoreDonationController;
use App\Http\Controllers\Api\Donations\UpdateDonationController;
use App\Http\Controllers\Api\Notifications\ListNotificationsController;
use App\Http\Controllers\Api\Notifications\MarkAllNotificationsReadController;
use App\Http\Controllers\Api\Notifications\MarkNotificationReadController;
use App\Http\Controllers\Api\Notifications\UnreadNotificationsCountController;
use App\Http\Controllers\Api\Profile\ShowProfileController;
use App\Http\Controllers\Api\Profile\UpdatePasswordController;
use App\Http\Controllers\Api\Profile\UpdateProfileController;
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
    Route::get('/my-donations', ListMyDonationsController::class)->name('api.v1.donations.mine');
    Route::get('/donations/{donation}', ShowDonationController::class)->name('api.v1.donations.show');
    Route::patch('/donations/{donation}', UpdateDonationController::class)->name('api.v1.donations.update');
    Route::delete('/donations/{donation}', CancelDonationController::class)->name('api.v1.donations.cancel');

    Route::post('/donations/{donation}/claim', ClaimDonationController::class)->name('api.v1.donations.claim');
    Route::get('/donations/{donation}/pickup-code', ShowPickupCodeController::class)->name('api.v1.donations.pickup-code');

    Route::get('/claims', ListClaimsController::class)->name('api.v1.claims.index');
    Route::post('/claims/{claim}/pickup', ConfirmPickupController::class)
        ->middleware('throttle:5,1')
        ->name('api.v1.claims.pickup');
    Route::post('/claims/{claim}/deliver', ConfirmDeliveryController::class)->name('api.v1.claims.deliver');
    Route::delete('/claims/{claim}', CancelClaimController::class)->name('api.v1.claims.cancel');

    Route::get('/notifications', ListNotificationsController::class)->name('api.v1.notifications.index');
    Route::get('/notifications/unread-count', UnreadNotificationsCountController::class)->name('api.v1.notifications.unread-count');
    Route::post('/notifications/read-all', MarkAllNotificationsReadController::class)->name('api.v1.notifications.read-all');
    Route::post('/notifications/{notification}/read', MarkNotificationReadController::class)
        ->whereUuid('notification')
        ->name('api.v1.notifications.read');

    Route::get('/profile', ShowProfileController::class)->name('api.v1.profile.show');
    Route::patch('/profile', UpdateProfileController::class)->name('api.v1.profile.update');
    Route::put('/profile/password', UpdatePasswordController::class)
        ->middleware('throttle:5,1')
        ->name('api.v1.profile.password');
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
