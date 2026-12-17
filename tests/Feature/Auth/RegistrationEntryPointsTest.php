<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

use function Pest\Laravel\get;

dataset('registration entry points', [
    'welcome' => ['home', 'Welcome'],
    'login' => ['login', 'auth/Login'],
]);

test('registration entry points are offered while registration is enabled', function (string $routeName, string $component) {
    skipUnlessFortifyHas(Features::registration());

    get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('canRegister', true),
        );
})->with('registration entry points');

test('registration entry points are hidden when registration is disabled', function (string $routeName, string $component) {
    config(['fortify.features' => array_values(array_filter(
        config('fortify.features'),
        fn (string $feature): bool => $feature !== Features::registration(),
    ))]);

    get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('canRegister', false),
        );
})->with('registration entry points');
