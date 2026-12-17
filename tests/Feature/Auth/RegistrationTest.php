<?php

declare(strict_types=1);

use App\Enums\Identity\UserStatus;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;

use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    skipUnlessFortifyHas(Features::registration());
});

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
