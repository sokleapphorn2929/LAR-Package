<?php

use Illuminate\Support\Facades\Route;
use LarPackage\AuthKit\Http\Controllers\AccountController;
use LarPackage\AuthKit\Http\Controllers\AssetController;
use LarPackage\AuthKit\Http\Controllers\ConfirmPasswordController;
use LarPackage\AuthKit\Http\Controllers\RecoveryCodesController;

/*
 * Bundled CSS/JS. These assets are served by the package so a host
 * application does not have to run an npm build step.
 */
Route::get('/assets/{path}', AssetController::class)
    ->where('path', '.*')
    ->name('asset');

$authMiddleware = [config('fortify.auth_middleware', 'auth').':'.config('fortify.guard', 'web')];

Route::middleware($authMiddleware)->group(function () {
    Route::get('/account', AccountController::class)->name('account');

    Route::get('/account/confirm-password', ConfirmPasswordController::class)
        ->middleware('password.confirm')
        ->name('account.confirm-password');

    Route::get('/account/recovery-codes', RecoveryCodesController::class)
        ->middleware('password.confirm')
        ->name('account.recovery-codes');
});
