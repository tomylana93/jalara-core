<?php

declare(strict_types=1);

use App\Actions\Identity\RevokeUserSessions;
use App\Enums\Identity\UserStatus;
use App\Http\Middleware\EnforceSecurityStamp;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Passkeys\Events\PasskeyRegistered;

function storeSessionRow(User $user, ?string $agent = null, ?int $lastActive = null, ?string $id = null): string
{
    $id ??= Str::random(40);

    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $user->id,
        'ip_address' => '192.0.2.1',
        'user_agent' => $agent,
        'payload' => base64_encode(json_encode(sessionFor($user), JSON_THROW_ON_ERROR)),
        'last_activity' => $lastActive ?? now()->getTimestamp(),
    ]);

    return $id;
}

test('security sessions only expose allowlisted metadata for this users active sessions', function () {
    $user = User::factory()->create();
    $current = storeSessionRow($user, 'Firefox Linux');
    storeSessionRow($user, 'Edg Chrome Windows', now()->subMinute()->getTimestamp());
    storeSessionRow($user, 'Chrome Android Linux', now()->subMinutes(2)->getTimestamp());
    storeSessionRow($user, 'Safari iPhone', now()->subMinutes(3)->getTimestamp());
    storeSessionRow($user, 'Safari Macintosh', now()->subMinutes(4)->getTimestamp());
    storeSessionRow($user, null, now()->subMinutes(5)->getTimestamp());
    storeSessionRow($user, 'Firefox Linux', now()->subDay()->getTimestamp());
    storeSessionRow(User::factory()->create(), 'private agent');

    $this->actingAs($user)->withCookie(config('session.cookie'), $current)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sessions', 6)
            ->has('sessions.0', fn (Assert $row) => $row
                ->where('device', 'Firefox on Linux')
                ->where('current', true)
                ->where('ip', '192.0.2.1')
                ->has('lastActive')
            )
            ->where('sessions.1.device', 'Edge on Windows')
            ->where('sessions.1.current', false)
            ->where('sessions.2.device', 'Chrome on Android')
            ->where('sessions.3.device', 'Safari on iOS')
            ->where('sessions.4.device', 'Safari on macOS')
            ->where('sessions.5.device', 'Unknown device')
            ->missing('auth.user.security_stamp')
        );
});

test('logout other sessions requires a password even after recent confirmation and is throttled', function () {
    $user = User::factory()->create();
    $other = storeSessionRow($user);
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $url = route('security.sessions.logout-others');
    $this->post($url)->assertSessionHasErrors('session_password');

    for ($i = 0; $i < 5; $i++) {
        $this->post($url, ['session_password' => 'wrong'])->assertSessionHasErrors('session_password')
            ->assertSessionMissing('_old_input.session_password');
    }

    $this->post($url, ['session_password' => 'password'])->assertTooManyRequests();
    $this->assertDatabaseHas('sessions', ['id' => $other]);
    expect($user->fresh()->security_stamp)->toBe($user->security_stamp);
});

test('revocation matrix rotates credentials and deletes database sessions', function (string $operation, bool $keep) {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->create();
    $stamp = $user->security_stamp;
    $remember = $user->remember_token;
    $current = storeSessionRow($user);
    $other = storeSessionRow($user);
    $unrelated = storeSessionRow(User::factory()->create());

    if ($operation !== 'password reset') {
        $this->actingAs($user)->withCookie(config('session.cookie'), $current)
            ->withSession(['auth.password_confirmed_at' => time()]);
    }

    $response = match ($operation) {
        'password change' => $this->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]),
        'password reset' => $this->post(route('password.update'), [
            'token' => Password::broker()->createToken($user),
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]),
        'disable 2FA' => $this->delete(route('two-factor.disable')),
        'regenerate recovery codes' => $this->post(route('two-factor.regenerate-recovery-codes')),
        'delete passkey' => $this->delete(route('passkey.destroy', createPasskeyFor($user))),
        'logout others' => $this->post(route('security.sessions.logout-others'), ['session_password' => 'password']),
        'deactivate' => $this->post(route('profile.deactivate'), ['password' => 'password']),
        default => throw new LogicException('Unknown revocation operation'),
    };

    $response->assertRedirect()->assertSessionHasNoErrors();
    $updated = $user->fresh();
    expect($updated->security_stamp)->not->toBe($stamp)
        ->and($updated->remember_token)->not->toBe($remember);
    $this->assertDatabaseMissing('sessions', ['id' => $other]);
    $this->assertDatabaseHas('sessions', ['id' => $unrelated]);

    if ($keep) {
        $this->assertDatabaseHas('sessions', ['id' => $current]);
    } else {
        $this->assertDatabaseMissing('sessions', ['id' => $current]);
    }

    if ($keep || $operation === 'password change') {
        $response->assertSessionHas(EnforceSecurityStamp::KEY, $updated->security_stamp);
        $this->assertAuthenticatedAs($updated);
        expect(session()->getId() === $current)->toBe($keep);
    } else {
        $response->assertSessionMissing(EnforceSecurityStamp::KEY);
        $this->assertGuest();
    }
})->with([
    'password change' => ['password change', false],
    'password reset' => ['password reset', false],
    'disable 2FA' => ['disable 2FA', true],
    'regenerate codes' => ['regenerate recovery codes', true],
    'delete passkey' => ['delete passkey', true],
    'logout others' => ['logout others', true],
    'deactivate' => ['deactivate', false],
]);

test('a rewritten revoked database session and its old remember cookie cannot authenticate', function (string $revocation) {
    $user = User::factory()->create();
    $captured = sessionFor($user);
    $remember = $user->id.'|'.$user->remember_token.'|'.$user->password;
    $oldId = storeSessionRow($user);

    if ($revocation === 'logout others') {
        $this->actingAs($user)->post(route('security.sessions.logout-others'), ['session_password' => 'password'])
            ->assertSessionHasNoErrors();
    } elseif ($revocation === 'deactivation') {
        $this->actingAs($user)->post(route('profile.deactivate'), ['password' => 'password'])
            ->assertRedirect(route('login'));
    } else {
        DB::transaction(function () use ($user): void {
            $user->status = UserStatus::Suspended;
            $user->save();
            resolve(RevokeUserSessions::class)->handle($user);
        });
    }

    $this->assertDatabaseMissing('sessions', ['id' => $oldId]);

    if ($revocation !== 'logout others') {
        User::query()->whereKey($user->id)->update(['status' => UserStatus::Active]);
    }

    // Model a request that saves its original session payload after the revocation commits.
    DB::table('sessions')->insert([
        'id' => $oldId, 'user_id' => $user->id, 'payload' => base64_encode(json_encode($captured, JSON_THROW_ON_ERROR)), 'last_activity' => time(),
    ]);

    Auth::forgetGuards();
    session()->flush();
    config(['session.driver' => 'database']);
    Session::forgetDrivers();
    $this->app->forgetInstance('session.store');

    $cookie = config('session.cookie');
    $this->withCookie($cookie, $oldId)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
    $this->assertDatabaseMissing('sessions', ['id' => $oldId]);

    Auth::forgetGuards();
    $this->withCookie($cookie, Str::random(40))->withCookie(Auth::guard()->getRecallerName(), $remember)
        ->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
})->with(['logout others', 'deactivation', 'suspension']);

test('two factor enrollment and confirmation do not revoke sessions', function () {
    enableTwoFactor();
    $user = User::factory()->create();
    $stamp = $user->security_stamp;
    $remember = $user->remember_token;
    $other = storeSessionRow($user);

    $provider = $this->mock(TwoFactorAuthenticationProvider::class);
    $provider->shouldReceive('generateSecretKey')->once()->andReturn('secret');
    $provider->shouldReceive('verify')->once()->with('secret', '123456')->andReturnTrue();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.enable'))->assertRedirect()->assertSessionHasNoErrors();

    $this->post(route('two-factor.confirm'), ['code' => '123456'])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('sessions', ['id' => $other]);
    expect($user->fresh()->security_stamp)->toBe($stamp)
        ->and($user->fresh()->remember_token)->toBe($remember);
});

test('a Fortify mutation rolls back if session revocation cannot finish', function () {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->create();
    $stamp = $user->security_stamp;
    $other = storeSessionRow($user);

    Event::listen(function (RecoveryCodesGenerated $event): void {
        throw new RuntimeException('Interrupted recovery-code regeneration');
    });

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->postJson(route('two-factor.regenerate-recovery-codes'))
        ->assertInternalServerError()
        ->assertSessionHas(EnforceSecurityStamp::KEY, $stamp);

    $this->assertDatabaseHas('sessions', ['id' => $other]);
    expect($user->fresh()->security_stamp)->toBe($stamp)
        ->and($user->fresh()->recoveryCodes())->toBe(['recovery-code-1']);
});

test('a newly registered passkey leaves existing sessions intact', function () {
    $user = User::factory()->create();
    $other = storeSessionRow($user);
    $passkey = createPasskeyFor($user);

    event(new PasskeyRegistered($user, $passkey));

    $this->assertDatabaseHas('sessions', ['id' => $other]);
    expect($user->fresh()->security_stamp)->toBe($user->security_stamp)
        ->and($user->fresh()->remember_token)->toBe($user->remember_token);
});
