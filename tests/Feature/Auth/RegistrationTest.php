<?php

declare(strict_types=1);

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeAll(function (): void {
    $_SERVER['AUTH_REGISTRATION_ENABLED'] = 'true';
});

afterAll(function (): void {
    unset($_SERVER['AUTH_REGISTRATION_ENABLED']);
});

test('registration entry points are visible when registration is enabled', function (string $routeName, string $component): void {
    get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component($component)
            ->where('canRegister', true),
        );
})->with([
    'welcome' => ['home', 'Welcome'],
    'login' => ['login', 'auth/Login'],
]);

test('registration screen can be rendered', function () {
    get(route('register'))
        ->assertOk();
});

test('new users can register', function () {
    $response = post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    expect(Str::isUuid($user->id, 7))->toBeTrue()
        ->and($user->status)->toBe(UserStatus::Active);
});

test('registration returns a validation error for a differently cased existing email', function () {
    User::factory()->create(['email' => 'Test@Example.com']);

    post(route('register.store'), [
        'name' => 'Another User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(1);
});

test('registration rejects requests above its rate limit', function (): void {
    $url = route('register.store');

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson($url)->assertUnprocessable()->assertHeader('X-RateLimit-Limit', '5');
    }

    $this->postJson($url)->assertTooManyRequests()->assertHeader('Retry-After');
});
