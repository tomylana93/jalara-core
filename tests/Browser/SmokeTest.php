<?php

declare(strict_types=1);

use App\Models\User;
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
