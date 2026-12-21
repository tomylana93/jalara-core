<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('registration entry points are hidden when registration is disabled', function (string $routeName, string $component): void {
    get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component($component)
            ->where('canRegister', false),
        );
})->with([
    'welcome' => ['home', 'Welcome'],
    'login' => ['login', 'auth/Login'],
]);

test('registration routes are unavailable when registration is disabled', function (): void {
    get('/register')->assertNotFound();
    post('/register')->assertNotFound();
});
