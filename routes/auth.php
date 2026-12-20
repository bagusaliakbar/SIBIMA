<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\GithubAuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Auth\WhatsAppOtpController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');

    Route::get('auth/whatsapp/login', [WhatsAppOtpController::class, 'showLogin'])
        ->name('auth.whatsapp.login');

    Route::get('auth/whatsapp/reset', [WhatsAppOtpController::class, 'showReset'])
        ->name('auth.whatsapp.reset');

    Route::post('auth/whatsapp/send', [WhatsAppOtpController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('auth.whatsapp.send');

    Route::post('auth/whatsapp/resend', [WhatsAppOtpController::class, 'resend'])
        ->middleware('throttle:4,1')
        ->name('auth.whatsapp.resend');

    Route::post('auth/whatsapp/cancel', [WhatsAppOtpController::class, 'cancel'])
        ->name('auth.whatsapp.cancel');

    Route::post('auth/whatsapp/verify-login', [WhatsAppOtpController::class, 'verifyLogin'])
        ->middleware('throttle:10,1')
        ->name('auth.whatsapp.verify-login');

    Route::post('auth/whatsapp/verify-reset', [WhatsAppOtpController::class, 'verifyReset'])
        ->middleware('throttle:10,1')
        ->name('auth.whatsapp.verify-reset');

    Route::post('auth/passkey/options', [PasskeyController::class, 'loginOptions'])
        ->middleware('throttle:15,1')
        ->name('auth.passkey.options');

    Route::post('auth/passkey/verify', [PasskeyController::class, 'loginVerify'])
        ->middleware('throttle:15,1')
        ->name('auth.passkey.verify');

    Route::get('csrf-token', function () {
        return response()->json([
            'csrf_token' => csrf_token(),
        ]);
    })->middleware('throttle:30,1')->name('csrf.refresh');
});

Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])
    ->middleware('throttle:15,1')
    ->name('auth.google.redirect');

Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:15,1')
    ->name('auth.google.callback');

Route::get('auth/github/redirect', [GithubAuthController::class, 'redirect'])
    ->middleware('throttle:15,1')
    ->name('auth.github.redirect');

Route::get('auth/github/callback', [GithubAuthController::class, 'callback'])
    ->middleware('throttle:15,1')
    ->name('auth.github.callback');

Route::middleware('auth')->group(function () {
    Route::delete('auth/google/unlink', [GoogleAuthController::class, 'unlink'])
        ->middleware('throttle:10,1')
        ->name('auth.google.unlink');
    Route::delete('auth/github/unlink', [GithubAuthController::class, 'unlink'])
        ->middleware('throttle:10,1')
        ->name('auth.github.unlink');

    Route::post('profile/passkeys/options', [PasskeyController::class, 'registerOptions'])
        ->middleware('throttle:10,1')
        ->name('profile.passkeys.options');

    Route::post('profile/passkeys', [PasskeyController::class, 'registerStore'])
        ->middleware('throttle:10,1')
        ->name('profile.passkeys.store');

    Route::delete('profile/passkeys/{passkey}', [PasskeyController::class, 'destroy'])
        ->middleware('throttle:10,1')
        ->name('profile.passkeys.destroy');
    Route::post('session/keep-alive', function (\Illuminate\Http\Request $request) {
        $request->session()->put('last_activity_at', now()->timestamp);

        return response()->json([
            'ok' => true,
            'csrf_token' => csrf_token(),
            'idle_timeout' => (int) config('session.idle_timeout', 60),
            'server_time' => now()->timestamp,
        ]);
    })->middleware('throttle:30,1')->name('session.keep-alive');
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

Route::get('logout', function () {
    return auth()->check()
        ? redirect()->route('portal.index')
        : redirect()->route('login');
});
