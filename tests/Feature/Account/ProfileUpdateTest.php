<?php

declare(strict_types=1);

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('account/Profile')
            ->where('mustVerifyEmail', false),
        );
});

test('profile page asks unverified users to verify their email', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('mustVerifyEmail', true));
});

test('account pages are served under account and settings is not a legacy alias', function () {
    $user = User::factory()->create();

    expect(route('profile.edit', absolute: false))->toBe('/account/profile')
        ->and(route('profile.deactivate', absolute: false))->toBe('/account/profile/deactivate')
        ->and(route('security.edit', absolute: false))->toBe('/account/security')
        ->and(route('user-password.update', absolute: false))->toBe('/account/password')
        ->and(route('appearance.edit', absolute: false))->toBe('/account/appearance');

    $this->actingAs($user)->get('/account')->assertRedirect('/account/profile');
    $this->actingAs($user)->get('/settings')->assertNotFound();
    $this->actingAs($user)->get('/settings/profile')->assertNotFound();
});

test('appearance page is displayed', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('appearance.edit'))
        ->assertInertia(fn (Assert $page) => $page->component('account/Appearance'));
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User')
        ->and($user->email)->toBe('test@example.com')
        ->and($user->email_verified_at)->toBeNull();
});

test('email is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'Test@Example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('test@example.com');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => 'Test@Example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'Taken@Example.com',
        ]);

    $response
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('profile.edit'));
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can deactivate their account and is signed out', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('profile.deactivate'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your account has been deactivated.');

    $this->assertGuest();
    expect($user->fresh())->not->toBeNull()
        ->and($user->fresh()->status)->toBe(UserStatus::Deactivated);
});

test('deactivation regenerates the session and csrf token', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['marker' => 'kept?']);
    $token = session()->token();

    $this->post(route('profile.deactivate'), ['password' => 'password']);

    expect(session()->has('marker'))->toBeFalse()
        ->and(session()->token())->not->toBe($token);
});

test('deactivation cycles the remember token so other devices lose remember-me access', function () {
    $user = User::factory()->create(['remember_token' => 'existing-token']);

    $this->actingAs($user)
        ->post(route('profile.deactivate'), ['password' => 'password'])
        ->assertRedirect(route('login'));

    expect($user->fresh()->remember_token)->not->toBe('existing-token')
        ->and($user->fresh()->status)->toBe(UserStatus::Deactivated);
});

test('correct password must be provided to deactivate account', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('profile.deactivate'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->status)->toBe(UserStatus::Active);
});

test('deactivation of a concurrently suspended account is forbidden and keeps it suspended', function () {
    $user = User::factory()->create();
    User::query()->whereKey($user->id)->update(['status' => UserStatus::Suspended]);

    $this->actingAs($user)
        ->post(route('profile.deactivate'), ['password' => 'password'])
        ->assertForbidden();

    expect($user->fresh()->status)->toBe(UserStatus::Suspended);
});

test('deactivation attempts are throttled', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->actingAs($user)->post(route('profile.deactivate'), ['password' => 'wrong-password']);
    }

    $this->actingAs($user)
        ->post(route('profile.deactivate'), ['password' => 'password'])
        ->assertTooManyRequests();

    expect($user->fresh()->status)->toBe(UserStatus::Active);
});

test('no self-deletion route exists', function () {
    expect(Route::has('profile.destroy'))->toBeFalse();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->delete('/account/profile', ['password' => 'password'])
        ->assertStatus(405);

    expect($user->fresh())->not->toBeNull();
});

test('unverified users can update their profile but cannot deactivate their account', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Name', 'email' => $user->email])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('profile.deactivate'), ['password' => 'password'])
        ->assertRedirect(route('verification.notice'));

    expect($user->fresh()->status)->toBe(UserStatus::Active);
});
