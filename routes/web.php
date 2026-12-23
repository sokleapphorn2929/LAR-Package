<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use LarPackage\AuthKit\Http\Controllers\AccountController;
use LarPackage\AuthKit\Http\Controllers\AssetController;
use LarPackage\AuthKit\Http\Controllers\ConfirmPasswordController;
use LarPackage\AuthKit\Http\Controllers\EmailCodeChallengeController;
use LarPackage\AuthKit\Http\Controllers\RecoveryCodesController;

/*
 * Bundled CSS/JS. These assets are served by the package so a host
 * application does not have to run an npm build step.
 */
Route::get('/assets/{path}', AssetController::class)
    ->where('path', '.*')
    ->name('asset');

$guard = config('fortify.guard', 'web');
$authMiddleware = [config('fortify.auth_middleware', 'auth').':'.$guard];
$accountMiddleware = $authMiddleware;

if (Features::enabled(Features::emailVerification()) && config('fortify.views', true)) {
    $accountMiddleware[] = 'verified';
}

Route::middleware($accountMiddleware)->group(function () {
    Route::get('/account', AccountController::class)->name('account');

    Route::get('/account/confirm-password', ConfirmPasswordController::class)
        ->middleware('password.confirm')
        ->name('account.confirm-password');

    Route::get('/account/recovery-codes', RecoveryCodesController::class)
        ->middleware('password.confirm')
        ->name('account.recovery-codes');
});

Route::middleware(['guest:'.$guard])->group(function () {
    Route::get('/email-code', [EmailCodeChallengeController::class, 'show'])
        ->name('email-code.challenge');

    Route::middleware('throttle:auth-kit-email-otp')->group(function () {
        Route::post('/email-code', [EmailCodeChallengeController::class, 'verify'])
            ->name('email-code.verify');

        Route::post('/email-code/resend', [EmailCodeChallengeController::class, 'resend'])
            ->name('email-code.resend');
    });
});
