<?php

declare(strict_types=1);

use App\Enums\Identity\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Vite;

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/vite-hot'));
});

test('login renders and signing in reaches the dashboard', function () {
    $user = User::factory()->create();

    visit('/login')
        ->assertSee('Log in to your account')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs()
        ->fill('email', $user->email)
        ->fill('password', 'password')
        ->press('Log in')
        ->assertPathIs('/dashboard')
        ->assertSee('Dashboard')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

test('a missing page has one heading and focuses the main landmark', function () {
    visit('/browser-smoke-missing')
        ->assertSee('Go home')
        ->assertSee('Page not found')
        ->assertCount('h1:visible', 1)
        ->assertFocused('main[tabindex="-1"]')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

test('an administrator suspends and reactivates a user', function () {
    Artisan::call('identity:sync-authorization');
    $admin = User::factory()->create();
    $role = Role::factory()->create();
    $role->syncPermissions([Permission::UsersView->value, Permission::UsersManageStatus->value]);
    $admin->assignRole($role);
    $target = User::factory()->create(['name' => 'Smoke Target']);

    visit('/login')
        ->fill('email', $admin->email)
        ->fill('password', 'password')
        ->click('[data-test="login-button"]')
        ->assertPathIs('/dashboard')
        ->click('Users')
        ->assertPathIs('/identity/users')
        ->assertCount('h1:visible', 1)
        ->assertSee('Smoke Target')
        ->click('Smoke Target')
        ->fill('password', 'password')
        ->click('[data-test="confirm-password-button"]')
        ->assertPathIs("/identity/users/{$target->id}")
        ->assertCount('h1:visible', 1)
        ->click('[data-test="suspend-user-button"]')
        ->click('[data-test="confirm-suspend-user-button"]')
        ->assertSee('Reactivate user')
        ->click('[data-test="reactivate-user-button"]')
        ->assertSee('Suspend user')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});
