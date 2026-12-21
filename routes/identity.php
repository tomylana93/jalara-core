<?php

declare(strict_types=1);

use App\Http\Controllers\Identity\UserController;
use App\Models\User;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::prefix('identity/users')->name('identity.users.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [UserController::class, 'index'])->can('viewAny', User::class)->name('index');
    Route::get('create', [UserController::class, 'create'])->can('create', User::class)->middleware(RequirePassword::class)->name('create');
    Route::get('{user}', [UserController::class, 'show'])->whereUuid('user')->can('view', 'user')->middleware(RequirePassword::class)->name('show');

    Route::middleware('throttle:account-write')->group(function () {
        Route::post('/', [UserController::class, 'store'])->can('create', User::class)->name('store');
        Route::patch('{user}', [UserController::class, 'update'])->whereUuid('user')->can('update', 'user')->name('update');
        Route::put('{user}/roles', [UserController::class, 'roles'])->whereUuid('user')->can('syncRoles', 'user')->name('roles');
        Route::post('{user}/suspend', [UserController::class, 'suspend'])->whereUuid('user')->can('manageStatus', 'user')->name('suspend');
        Route::post('{user}/reactivate', [UserController::class, 'reactivate'])->whereUuid('user')->can('manageStatus', 'user')->name('reactivate');
    });
});
