<?php

declare(strict_types=1);

use App\Http\Middleware\EnforceSecurityStamp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('login screen can be rendered', function () {
    get(route('login'))
        ->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    skipUnlessFortifyHas(Features::twoFactorAuthentication());

    enableTwoFactor();

    $user = User::factory()->withTwoFactor()->create();

    post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id);
    assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    actingAs($user)->post(route('logout'))
        ->assertRedirect(route('home'));

    assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])
        ->assertTooManyRequests();
});

test('sign in upgrades a legacy password hash and stamps the session', function () {
    $oldHash = password_hash('password', PASSWORD_BCRYPT, ['cost' => 5]);
    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['password' => $oldHash]);

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false))
        ->assertSessionHas(EnforceSecurityStamp::KEY, $user->security_stamp);

    expect($user->fresh()->password)->not->toBe($oldHash)
        ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('a delayed sign in hash upgrade cannot overwrite a concurrent password change', function () {
    $user = User::factory()->create();
    $changedHash = Hash::make('new-password');

    Hash::shouldReceive('check')->once()->with('password', $user->password)->andReturnTrue();
    Hash::shouldReceive('needsRehash')->once()->with($user->password)->andReturnTrue();
    Hash::shouldReceive('make')->once()->with('password')
        ->andReturnUsing(function () use ($user, $changedHash): string {
            DB::table('users')->where('id', $user->id)->update(['password' => $changedHash]);

            return $user->password;
        });

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => trans('auth.failed')]);

    assertGuest();
    expect($user->fresh()->password)->toBe($changedHash);
});
