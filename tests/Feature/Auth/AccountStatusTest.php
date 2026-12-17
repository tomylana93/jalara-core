<?php

declare(strict_types=1);

use App\Auth\BlockedAccount;
use App\Enums\Identity\UserStatus;
use App\Http\Middleware\EnforceSecurityStamp;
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
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Passkeys\Passkeys;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withCookie;
use function Pest\Laravel\withSession;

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

test('blocked password sign-in is neutral until the password is proven', function (UserStatus $status) {
    $user = User::factory()->state(['status' => $status])->create();
    Event::fake([Login::class]);

    post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => trans('auth.failed')]);
    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => BlockedAccount::MESSAGE])
        ->assertSessionMissing(EnforceSecurityStamp::KEY);

    assertGuest();
    Event::assertNotDispatched(Login::class);
})->with('non-active statuses');

test('blocked users with two-factor authentication receive a normal challenge and invalid code response', function (UserStatus $status) {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->state(['status' => $status])->create();
    Event::fake([TwoFactorAuthenticationFailed::class]);

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));
    get(route('two-factor.login'))->assertOk();

    post(route('two-factor.login.store'), ['recovery_code' => 'invalid'])
        ->assertSessionHasErrors(['recovery_code' => 'The provided two factor recovery code was invalid.']);

    assertGuest();
    Event::assertDispatched(TwoFactorAuthenticationFailed::class);
    expect($user->fresh()->recoveryCodes())->toBe(['recovery-code-1']);
})->with('non-active statuses');

test('blocked two-factor sign-in discloses only after proof and consumes no recovery code', function (UserStatus $status, bool $blockedBeforeChallenge, array $answer) {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->state([
        'status' => $blockedBeforeChallenge ? $status : UserStatus::Active,
    ])->create();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $user->status = $status;
    $user->save();

    if (isset($answer['code'])) {
        $this->mock(TwoFactorAuthenticationProvider::class)->shouldReceive('verify')
            ->once()->with('secret', '123456')->andReturnTrue();
    }

    Event::fake([Login::class, ValidTwoFactorAuthenticationCodeProvided::class, RecoveryCodeReplaced::class]);

    post(route('two-factor.login.store'), $answer)
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => BlockedAccount::MESSAGE]);
    get(route('two-factor.login'))->assertRedirect(route('login'));

    assertGuest();
    Event::assertNotDispatched(Login::class);
    Event::assertNotDispatched(ValidTwoFactorAuthenticationCodeProvided::class);
    Event::assertNotDispatched(RecoveryCodeReplaced::class);
    expect($user->fresh()->recoveryCodes())->toBe(['recovery-code-1']);
})->with('non-active statuses')->with([true, false])->with([
    'recovery code' => [['recovery_code' => 'recovery-code-1']],
    'authentication code' => [['code' => '123456']],
]);

test('an active user completes the two-factor challenge with a recovery code', function () {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->create();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirect(route('dashboard', absolute: false))
        ->assertSessionHas(EnforceSecurityStamp::KEY, $user->security_stamp);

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
        ->assertOk()
        ->assertSessionHas(EnforceSecurityStamp::KEY, $user->security_stamp);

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

test('passkey authorization permits an active account', function () {
    $passkey = createPasskeyFor(User::factory()->create());

    expect(Passkeys::allowsLogin(Request::create('/'), $passkey))->toBeTrue();
});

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
