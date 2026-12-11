<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\OrganizerRegistrationController;
use App\Http\Controllers\Auth\OtpVerificationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('organizer/register', [OrganizerRegistrationController::class, 'create'])->name('organizer.register');
    Route::post('organizer/username-suggestion', [OrganizerRegistrationController::class, 'suggestUsername'])
        ->middleware('throttle:username-suggestion')->name('organizer.username-suggestion');
    Route::post('organizer/username-availability', [OrganizerRegistrationController::class, 'checkUsernameAvailability'])
        ->middleware('throttle:username-availability')->name('organizer.username-availability');
    Route::post('organizer/register', [OrganizerRegistrationController::class, 'store'])->middleware('throttle:registration-request')->name('organizer.register.store');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset-request')
        ->name('password.email');

    Route::get('otp/verify', [OtpVerificationController::class, 'create'])
        ->name('otp.verify.form');

    Route::post('otp/verify', [OtpVerificationController::class, 'store'])
        ->middleware('throttle:otp-verify')
        ->name('otp.verify');

    Route::post('otp/resend', [OtpVerificationController::class, 'resend'])
        ->middleware('throttle:otp-resend')
        ->name('otp.resend');

    Route::get('reset-password', fn () => redirect()->route('password.request'))
        ->name('password.reset.request');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware(['auth', 'active', 'auth.session'])->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
