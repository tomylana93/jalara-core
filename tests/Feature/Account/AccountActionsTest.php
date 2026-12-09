<?php

declare(strict_types=1);

use App\Actions\Account\DeactivateAccount;
use App\Actions\Account\UpdatePassword;
use App\Actions\Account\UpdateProfile;
use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Passkey;

test('update profile canonicalizes the email and resets verification when it changes', function () {
    $user = User::factory()->create();

    resolve(UpdateProfile::class)->handle($user, 'New Name', 'New@Example.com');

    $user->refresh();

    expect($user->name)->toBe('New Name')
        ->and($user->email)->toBe('new@example.com')
        ->and($user->email_verified_at)->toBeNull();
});

test('update profile keeps verification when only the email case differs', function () {
    $user = User::factory()->create(['email' => 'same@example.com']);

    resolve(UpdateProfile::class)->handle($user, 'New Name', 'SAME@example.com');

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('update profile translates an email unique violation and keeps the transaction usable', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();

    expect(fn () => resolve(UpdateProfile::class)->handle($user, 'Name', 'Taken@Example.com'))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('email');
        });

    // The outer RefreshDatabase transaction must still accept queries (no 25P02).
    expect(User::query()->count())->toBe(2);
});

test('update profile propagates unrelated unique violations', function () {
    $other = User::factory()->create();
    $user = User::factory()->create();
    $user->id = $other->id;

    expect(fn () => resolve(UpdateProfile::class)->handle($user, 'Name', $user->email))
        ->toThrow(UniqueConstraintViolationException::class);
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
    Passkey::unguarded(fn () => $user->passkeys()->create([
        'name' => 'Key',
        'credential_id' => 'cred-1',
        'credential' => [],
    ]));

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
