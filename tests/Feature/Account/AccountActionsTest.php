<?php

declare(strict_types=1);

use App\Actions\Account\DeactivateAccount;
use App\Actions\Account\UpdatePassword;
use App\Actions\Account\UpdateProfile;
use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Passkey;

test('update profile modifies the name and preserves the email and its verification', function () {
    $user = User::factory()->create();

    resolve(UpdateProfile::class)->handle($user, 'New Name');

    expect($user->fresh()->name)->toBe('New Name')
        ->and($user->fresh()->email)->toBe($user->email)
        ->and($user->fresh()->email_verified_at)->not->toBeNull();
});

test('the database rejects case-only email duplicates and leaves the transaction usable', function () {
    User::factory()->create(['email' => 'Foo@x.test']);

    expect(fn () => DB::transaction(
        fn () => User::factory()->create(['email' => 'foo@x.test'])
    ))->toThrow(UniqueConstraintViolationException::class)
        ->and(User::query()->count())->toBe(1);
});

test('update password changes the hash with the correct current password', function () {
    $user = User::factory()->create();

    resolve(UpdatePassword::class)->handle($user, 'password', 'new-password');

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('update password rejects an incorrect current password without http', function () {
    $user = User::factory()->create();
    $hash = $user->password;

    expect(fn () => resolve(UpdatePassword::class)->handle($user, 'wrong-password', 'new-password'))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('current_password');
        })
        ->and($user->refresh()->password)->toBe($hash);
});

test('deactivate account transitions an active user and preserves the record and passkeys', function () {
    $user = User::factory()->create();
    $hash = $user->password;
    createPasskeyFor($user);

    resolve(DeactivateAccount::class)->handle($user, 'password');

    expect($user->status)->toBe(UserStatus::Deactivated)
        ->and($user->fresh()->status)->toBe(UserStatus::Deactivated)
        ->and($user->fresh()->password)->toBe($hash)
        ->and(Passkey::query()->count())->toBe(1);
});

test('deactivate account rejects an incorrect password without http', function () {
    $user = User::factory()->create();

    expect(fn () => resolve(DeactivateAccount::class)->handle($user, 'wrong-password'))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('password');
        })
        ->and($user->fresh()->status)->toBe(UserStatus::Active);
});

test('deactivate account never overwrites a concurrently suspended account', function () {
    $user = User::factory()->create();

    User::query()->whereKey($user->id)->update(['status' => UserStatus::Suspended]);

    expect($user->status)->toBe(UserStatus::Active)
        ->and(fn () => resolve(DeactivateAccount::class)->handle($user, 'password'))
        ->toThrow(AuthorizationException::class)
        ->and($user->fresh()->status)->toBe(UserStatus::Suspended);
});

test('deactivate account does not transition an already deactivated account', function () {
    $user = User::factory()->deactivated()->create();

    expect(fn () => resolve(DeactivateAccount::class)->handle($user, 'password'))
        ->toThrow(AuthorizationException::class)
        ->and($user->fresh()->status)->toBe(UserStatus::Deactivated);
});
