<?php

declare(strict_types=1);

use App\Actions\Identity\RevokeUserSessions;
use App\Http\Middleware\EnforceSecurityStamp;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Features;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    skipUnlessFortifyHas(Features::twoFactorAuthentication());
});

test('two factor challenge redirects to login when not authenticated', function () {
    get(route('two-factor.login'))
        ->assertRedirect(route('login'));
});

test('two factor challenge can be rendered', function () {
    enableTwoFactor();

    $user = User::factory()->withTwoFactor()->create();

    post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/TwoFactorChallenge'),
        );
});

test('an active account signs in after a valid TOTP and an invalid TOTP fails normally', function () {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->create();
    $provider = $this->mock(TwoFactorAuthenticationProvider::class);
    $provider->shouldReceive('verify')->with('secret', '000000')->once()->andReturnFalse();
    $provider->shouldReceive('verify')->with('secret', '123456')->once()->andReturnTrue();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    post(route('two-factor.login.store'), ['code' => '123456'])
        ->assertRedirect(route('dashboard', absolute: false))
        ->assertSessionHas(EnforceSecurityStamp::KEY, $user->security_stamp);

    $this->assertAuthenticatedAs($user);
});

test('a rotated security stamp expires an already challenged active account', function () {
    enableTwoFactor();
    $user = User::factory()->withTwoFactor()->create();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));
    resolve(RevokeUserSessions::class)->handle($user);

    post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertSessionHasErrors('recovery_code');

    $this->assertGuest();
    expect($user->fresh()->recoveryCodes())->toBe(['recovery-code-1']);
});
