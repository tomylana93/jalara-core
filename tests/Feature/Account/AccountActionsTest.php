<?php

declare(strict_types=1);

use App\Actions\Account\DeleteAccount;
use App\Actions\Account\UpdatePassword;
use App\Actions\Account\UpdateProfile;
use App\Models\User;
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

test('delete account removes the user and their passkeys', function () {
    $user = User::factory()->create();
    Passkey::unguarded(fn () => $user->passkeys()->create([
        'name' => 'Key',
        'credential_id' => 'cred-1',
        'credential' => [],
    ]));

    resolve(DeleteAccount::class)->handle($user, 'password');

    expect($user->fresh())->toBeNull()
        ->and(Passkey::query()->count())->toBe(0);
});

test('delete account rejects an incorrect password without http', function () {
    $user = User::factory()->create();

    expect(fn () => resolve(DeleteAccount::class)->handle($user, 'wrong-password'))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('password');
        })
        ->and($user->fresh())->not->toBeNull();
});
