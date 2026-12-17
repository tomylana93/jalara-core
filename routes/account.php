<?php

declare(strict_types=1);

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('account', '/account/profile');

    Route::get('account/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('account/profile', [ProfileController::class, 'update'])
        ->middleware('throttle:account-write')
        ->name('profile.update');

    Route::post('account/profile/email', [ProfileController::class, 'requestEmailChange'])
        ->middleware('throttle:account-write')
        ->name('profile.email.request');
});

Route::get('account/profile/email/{user}/{hash}', [ProfileController::class, 'confirmEmailChange'])
    ->whereUuid('user')
    ->where('hash', '[a-f0-9]{64}')
    ->middleware('signed')
    ->name('profile.email.confirm');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('account/profile/deactivate', [ProfileController::class, 'deactivate'])
        ->middleware('throttle:6,1')
        ->name('profile.deactivate');

    Route::get('account/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('account/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::post('account/security/sessions/logout-others', [SecurityController::class, 'logoutOtherSessions'])
        ->middleware('throttle:account-write')
        ->name('security.sessions.logout-others');

    Route::inertia('account/appearance', 'account/Appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', fn () => response()->json([
    'enroll' => route('security.edit'),
    'manage' => route('security.edit'),
]))->name('well-known.passkeys');
