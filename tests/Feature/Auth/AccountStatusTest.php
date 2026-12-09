<?php

declare(strict_types=1);

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Features;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

/**
 * Starts a session for the user the way the guard stores it, without going through actingAs().
 *
 * @return array<string, string>
 */
function sessionFor(User $user): array
{
    return [Auth::guard()->getName() => $user->id];
}

test('user ids are uuid version 7 and related keys use the same type', function () {
    $user = User::factory()->create();
    $passkey = Passkey::unguarded(fn () => $user->passkeys()->create([
        'name' => 'Key',
        'credential_id' => 'cred-1',
        'credential' => [],
    ]));

    expect(Str::isUuid($user->id, 7))->toBeTrue()
        ->and($user->getKeyType())->toBe('string')
        ->and($passkey->user_id)->toBe($user->id)
        ->and($passkey->user->getKey())->toBe($user->id)
        ->and(DB::selectOne("select data_type from information_schema.columns where table_name = 'users' and column_name = 'id'")->data_type)->toBe('uuid')
        ->and(DB::selectOne("select data_type from information_schema.columns where table_name = 'sessions' and column_name = 'user_id'")->data_type)->toBe('uuid')
        ->and(DB::selectOne("select data_type from information_schema.columns where table_name = 'passkeys' and column_name = 'user_id'")->data_type)->toBe('uuid');
});

test('new users default to active, including before a refresh', function () {
    $created = User::query()->create(['name' => 'New', 'email' => 'new@example.com', 'password' => 'password']);

    expect($created->status)->toBe(UserStatus::Active)
        ->and($created->fresh()->status)->toBe(UserStatus::Active)
        ->and(User::factory()->create()->status)->toBe(UserStatus::Active);
});

test('the database rejects invalid status values', function () {
    $user = User::factory()->create();

    // A savepoint keeps the outer test transaction usable after the constraint violation.
    expect(fn () => DB::transaction(fn () => DB::table('users')->where('id', $user->id)->update(['status' => 'archived'])))
        ->toThrow(QueryException::class);

    expect($user->fresh()->status)->toBe(UserStatus::Active);
});

test('status is not mass assignable', function () {
    $user = User::factory()->create();

    $user->fill(['status' => UserStatus::Suspended->value])->save();

    expect($user->fresh()->status)->toBe(UserStatus::Active);
});

test('every status value is stable', function () {
    expect(collect(UserStatus::cases())->mapWithKeys(fn (UserStatus $status) => [$status->name => $status->value])->all())
        ->toBe(['Active' => 'active', 'Deactivated' => 'deactivated', 'Suspended' => 'suspended']);
});

test('active users can sign in with a password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('non-active users cannot sign in with a correct password', function (UserStatus $status) {
    $user = User::factory()->create();
    User::query()->whereKey($user->id)->update(['status' => $status]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect($user->fresh()->status)->toBe($status);
})->with([UserStatus::Deactivated, UserStatus::Suspended]);

test('non-active users with two-factor authentication get no challenge session', function () {
    Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);
    $user = User::factory()->withTwoFactor()->deactivated()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(session()->has('login.id'))->toBeFalse();
});

test('an account that stops being active during the two-factor challenge is rejected immediately', function (UserStatus $status, array $answer) {
    Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);
    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    User::query()->whereKey($user->id)->update(['status' => $status]);
    Event::fake();

    $this->post(route('two-factor.login.store'), $answer)
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors();
    $this->get(route('two-factor.login'))->assertRedirect(route('login'));

    $this->assertGuest();
    Event::assertNotDispatched(Login::class);
    Event::assertNotDispatched(ValidTwoFactorAuthenticationCodeProvided::class);
    Event::assertNotDispatched(TwoFactorAuthenticationFailed::class);
    expect($user->fresh()->recoveryCodes())->toBe(['recovery-code-1']);
})->with([UserStatus::Deactivated, UserStatus::Suspended])->with([
    'recovery code' => [['recovery_code' => 'recovery-code-1']],
    'authentication code' => [['code' => '123456']],
]);

test('an active user completes the two-factor challenge with a recovery code', function () {
    Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);
    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->recoveryCodes())->not->toContain('recovery-code-1');
});

test('an active session is resolved from the session store', function () {
    $user = User::factory()->create();

    $this->withSession(sessionFor($user))->get(route('dashboard'))->assertOk();

    $this->assertAuthenticatedAs($user);
});

test('existing sessions of non-active users are denied authenticated access', function (UserStatus $status) {
    $user = User::factory()->create();
    User::query()->whereKey($user->id)->update(['status' => $status]);

    $this->withSession(sessionFor($user))
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
})->with([UserStatus::Deactivated, UserStatus::Suspended]);

test('remember-me cookies authenticate active users only', function (UserStatus $status, bool $authenticated) {
    $user = User::factory()->create(['remember_token' => 'remember-token']);
    User::query()->whereKey($user->id)->update(['status' => $status]);
    $recaller = Auth::guard()->getRecallerName();

    $response = $this->withCookie($recaller, $user->id.'|remember-token|'.$user->password)->get(route('dashboard'));

    $response->assertStatus($authenticated ? 200 : 302);
    $authenticated ? $this->assertAuthenticatedAs($user) : $this->assertGuest();
})->with([
    'active' => [UserStatus::Active, true],
    'deactivated' => [UserStatus::Deactivated, false],
    'suspended' => [UserStatus::Suspended, false],
]);

test('only active accounts may sign in with a passkey', function (UserStatus $status, bool $allowed) {
    $user = User::factory()->create();
    User::query()->whereKey($user->id)->update(['status' => $status]);
    $passkey = Passkey::unguarded(fn () => $user->passkeys()->create([
        'name' => 'Key',
        'credential_id' => 'cred-1',
        'credential' => [],
    ]));

    expect(Passkeys::allowsLogin(Request::create('/'), $passkey->fresh()))->toBe($allowed);
})->with([
    'active' => [UserStatus::Active, true],
    'deactivated' => [UserStatus::Deactivated, false],
    'suspended' => [UserStatus::Suspended, false],
]);

test('password reset does not reactivate or reach non-active accounts', function (UserStatus $status) {
    Notification::fake();
    $user = User::factory()->create();
    User::query()->whereKey($user->id)->update(['status' => $status]);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.email'), ['email' => $user->email]);
    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasErrors('email');

    Notification::assertNotSentTo($user, ResetPassword::class);
    expect($user->fresh()->status)->toBe($status)
        ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
})->with([UserStatus::Deactivated, UserStatus::Suspended]);

test('signed email verification links cannot reactivate or verify non-active accounts', function (UserStatus $status) {
    $user = User::factory()->unverified()->create();
    User::query()->whereKey($user->id)->update(['status' => $status]);
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->get($url)->assertRedirect(route('login'));

    expect($user->fresh()->status)->toBe($status)
        ->and($user->fresh()->email_verified_at)->toBeNull();
})->with([UserStatus::Deactivated, UserStatus::Suspended]);

test('signed email verification links work with uuid identifiers for active users', function () {
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url)->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('registering creates an active uuid user', function () {
    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    expect(Str::isUuid($user->id, 7))->toBeTrue()
        ->and($user->status)->toBe(UserStatus::Active);
});
