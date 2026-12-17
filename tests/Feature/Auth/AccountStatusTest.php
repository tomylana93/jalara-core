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
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Passkeys\Passkeys;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withCookie;
use function Pest\Laravel\withSession;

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
    $passkey = createPasskeyFor($user);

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

test('non-active users cannot sign in with a correct password', function (UserStatus $status) {
    $user = User::factory()->state(['status' => $status])->create();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    assertGuest();
    expect($user->fresh()->status)->toBe($status);
})->with('non-active statuses');

test('non-active users with two-factor authentication get no challenge session', function () {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->deactivated()->create();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    assertGuest();
    expect(session()->has('login.id'))->toBeFalse();
});

test('an account that stops being active during the two-factor challenge is rejected immediately', function (UserStatus $status, array $answer) {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->create();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $user->status = $status;
    $user->save();
    Event::fake();

    post(route('two-factor.login.store'), $answer)
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors();
    get(route('two-factor.login'))->assertRedirect(route('login'));

    assertGuest();
    Event::assertNotDispatched(Login::class);
    Event::assertNotDispatched(ValidTwoFactorAuthenticationCodeProvided::class);
    Event::assertNotDispatched(TwoFactorAuthenticationFailed::class);
    expect($user->fresh()->recoveryCodes())->toBe(['recovery-code-1']);
})->with('non-active statuses')->with([
    'recovery code' => [['recovery_code' => 'recovery-code-1']],
    'authentication code' => [['code' => '123456']],
]);

test('an active user completes the two-factor challenge with a recovery code', function () {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->create();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('dashboard', absolute: false));

    assertAuthenticatedAs($user);
    expect($user->fresh()->recoveryCodes())->not->toContain('recovery-code-1');
});

test('an active session is resolved from the session store', function () {
    $user = User::factory()->create();

    withSession(sessionFor($user))->get(route('dashboard'))->assertOk();

    assertAuthenticatedAs($user);
});

test('existing sessions of non-active users are denied authenticated access', function (UserStatus $status) {
    $user = User::factory()->state(['status' => $status])->create();

    withSession(sessionFor($user))
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    assertGuest();
})->with('non-active statuses');

test('remember-me cookies authenticate active users', function () {
    $user = User::factory()->create(['remember_token' => 'remember-token']);
    $recaller = Auth::guard()->getRecallerName();

    withCookie($recaller, $user->id.'|remember-token|'.$user->password)
        ->get(route('dashboard'))
        ->assertOk();

    assertAuthenticatedAs($user);
});

test('remember-me cookies do not authenticate non-active users', function (UserStatus $status) {
    $user = User::factory()->state(['status' => $status])->create(['remember_token' => 'remember-token']);
    $recaller = Auth::guard()->getRecallerName();

    withCookie($recaller, $user->id.'|remember-token|'.$user->password)
        ->get(route('dashboard'))
        ->assertStatus(302)
        ->assertRedirect(route('login'));

    assertGuest();
})->with('non-active statuses');

test('only active accounts may sign in with a passkey', function (UserStatus $status, bool $allowed) {
    $user = User::factory()->state(['status' => $status])->create();
    $passkey = createPasskeyFor($user);

    expect(Passkeys::allowsLogin(Request::create('/'), $passkey->fresh()))->toBe($allowed);
})->with([
    'active' => [UserStatus::Active, true],
    'deactivated' => [UserStatus::Deactivated, false],
    'suspended' => [UserStatus::Suspended, false],
]);

test('password reset does not reactivate or reach non-active accounts', function (UserStatus $status) {
    Notification::fake();
    $user = User::factory()->state(['status' => $status])->create();
    $token = Password::broker()->createToken($user);

    post(route('password.email'), ['email' => $user->email]);
    post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasErrors('email');

    Notification::assertNotSentTo($user, ResetPassword::class);
    expect($user->fresh()->status)->toBe($status)
        ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
})->with('non-active statuses');

test('signed email verification links cannot reactivate or verify non-active accounts', function (UserStatus $status) {
    $user = User::factory()->unverified()->state(['status' => $status])->create();

    get(verificationUrl($user->id, $user->email))->assertRedirect(route('login'));

    expect($user->fresh()->status)->toBe($status)
        ->and($user->fresh()->email_verified_at)->toBeNull();
})->with('non-active statuses');
