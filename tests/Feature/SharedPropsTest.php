<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests receive the explicit guest shared contract', function () {
    config(['app.name' => 'Acme Operations']);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('app', ['name' => 'Acme Operations'])
            ->where('auth', ['user' => null])
            ->where('preferences', ['sidebarOpen' => true]),
        );
});

test('authenticated users receive only the allowlisted user summary', function () {
    $user = User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', [
                'id' => $user->id,
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
            ])
            ->where('auth.user.id', fn (mixed $id): bool => is_string($id))
            ->missing('name')
            ->missing('sidebarOpen'),
        );
});

test('the desktop sidebar preference follows the sidebar cookie', function (string $cookie, bool $expected) {
    $this->actingAs(User::factory()->create())
        ->withUnencryptedCookie('sidebar_state', $cookie)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('preferences.sidebarOpen', $expected));
})->with([
    'collapsed' => ['false', false],
    'expanded' => ['true', true],
]);
