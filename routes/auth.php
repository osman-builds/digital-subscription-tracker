<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Auth\VerifyEmailOtpController;
use App\Http\Middleware\EnforceSessionSecurity;
use App\Http\Middleware\EnsureNotAdmin;
use App\Http\Middleware\RejectBotSubmissions;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->middleware('throttle:web-public')
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware([RejectBotSubmissions::class.':register', 'throttle:5,10']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->middleware('throttle:web-public')
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware([RejectBotSubmissions::class.':login', 'throttle:20,1']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->middleware('throttle:web-public')
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware([RejectBotSubmissions::class.':forgot-password', 'throttle:5,10'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->middleware('throttle:web-public')
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware([RejectBotSubmissions::class.':reset-password', 'throttle:5,10'])
        ->name('password.store');
});

Route::middleware(['auth', EnsureNotAdmin::class, EnforceSessionSecurity::class])->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::post('verify-email-otp', VerifyEmailOtpController::class)
        ->middleware('throttle:6,1')
        ->name('verification.otp');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:3,60')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store'])
        ->middleware('throttle:6,1');

    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('throttle:30,1')
        ->name('logout');
});
