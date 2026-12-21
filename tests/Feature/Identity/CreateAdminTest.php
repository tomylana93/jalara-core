<?php

declare(strict_types=1);

use App\Enums\Identity\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

use function Pest\Laravel\assertDatabaseEmpty;

test('the bootstrap prompts for credentials, keeps the password private and supports explicit recovery', function () {
    $password = 'A-password-for-bootstrap!29';

    $this->mockArtisan('identity:create-admin')
        ->expectsQuestion('Name', 'First Administrator')
        ->expectsQuestion('Email', 'First@Example.test')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $password)
        ->doesntExpectOutputToContain($password)
        ->expectsOutput('Administrator created.')
        ->assertSuccessful();

    $role = Role::query()->where(Role::ADMINISTRATOR)->sole();
    $administrator = $role->usableAdministrators()->sole();

    expect($administrator->name)->toBe('First Administrator')
        ->and($administrator->email)->toBe('first@example.test')
        ->and($administrator->status)->toBe(UserStatus::Active)
        ->and($administrator->email_verified_at)->not->toBeNull()
        ->and(Hash::check($password, $administrator->password))->toBeTrue();

    $this->mockArtisan('identity:create-admin')
        ->expectsOutputToContain('A usable administrator already exists.')
        ->assertFailed();

    $this->mockArtisan('identity:create-admin', ['--force' => true])
        ->expectsQuestion('Name', 'Recovery Administrator')
        ->expectsQuestion('Email', 'recovery@example.test')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $password)
        ->doesntExpectOutputToContain($password)
        ->assertSuccessful();

    expect($role->usableAdministrators()->count())->toBe(2);
    assertDatabaseEmpty('model_has_permissions');
});

test('bootstrap validates against the password defaults and requires confirmation', function (string $password, string $confirmation, string $error) {
    Password::defaults(fn (): Password => Password::min(12));

    $this->mockArtisan('identity:create-admin')
        ->expectsQuestion('Name', 'Administrator')
        ->expectsQuestion('Email', 'admin@example.test')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $confirmation)
        ->expectsOutputToContain($error)
        ->doesntExpectOutputToContain($password)
        ->assertFailed();

    assertDatabaseEmpty('users');
})->with([
    'weak password' => ['123456789', '123456789', 'at least 12 characters'],
    'mismatched confirmation' => ['A-password-for-bootstrap!29', 'different', 'confirmation does not match'],
]);

test('bootstrap rejects a duplicate email and does not grant the existing account a role', function () {
    User::factory()->create(['email' => 'admin@example.test']);

    $this->mockArtisan('identity:create-admin')
        ->expectsQuestion('Name', 'Administrator')
        ->expectsQuestion('Email', 'ADMIN@example.test')
        ->expectsQuestion('Password', 'A-password-for-bootstrap!29')
        ->expectsQuestion('Confirm password', 'A-password-for-bootstrap!29')
        ->expectsOutput('An account with this email already exists.')
        ->assertFailed();

    assertDatabaseEmpty('model_has_roles');
});

test('bootstrap rechecks for a usable administrator after the credential prompts', function () {
    Password::defaults(function (): Password {
        $administrator = Role::query()->where(Role::ADMINISTRATOR)->sole();
        User::factory()->create()->assignRole($administrator);

        return Password::min(8);
    });

    $this->mockArtisan('identity:create-admin')
        ->expectsQuestion('Name', 'Administrator')
        ->expectsQuestion('Email', 'admin@example.test')
        ->expectsQuestion('Password', 'A-password-for-bootstrap!29')
        ->expectsQuestion('Confirm password', 'A-password-for-bootstrap!29')
        ->expectsOutputToContain('A usable administrator already exists.')
        ->assertFailed();

    expect(User::query()->count())->toBe(1);
});
