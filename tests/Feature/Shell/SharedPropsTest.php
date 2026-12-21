<?php

declare(strict_types=1);

use App\Enums\Identity\Permission as CatalogPermission;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('guests receive the explicit guest shared contract', function () {
    config(['app.name' => 'Acme Operations']);

    get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('app', ['name' => 'Acme Operations'])
            ->where('auth', ['user' => null, 'permissions' => []])
            ->where('preferences', ['sidebarOpen' => true]),
        );
});

test('authenticated users receive only the allowlisted user summary', function () {
    $user = User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $role = Role::factory()->create(['name' => 'reader']);
    $permission = Permission::factory()->create(['name' => CatalogPermission::UsersView->value]);
    $role->permissions()->attach($permission);
    $user->assignRole($role);

    actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', [
                'id' => $user->id,
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
            ])
            ->where('auth.permissions', [CatalogPermission::UsersView->value])
            ->where('auth.user.id', fn (mixed $id): bool => is_string($id))
            ->missing('name')
            ->missing('sidebarOpen'),
        );
});

test('the desktop sidebar preference follows the sidebar cookie', function (string $cookie, bool $expected) {
    actingAs(User::factory()->create())
        ->withUnencryptedCookie('sidebar_state', $cookie)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('preferences.sidebarOpen', $expected));
})->with([
    'collapsed' => ['false', false],
    'expanded' => ['true', true],
]);
