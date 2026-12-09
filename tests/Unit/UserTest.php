<?php

declare(strict_types=1);

use App\Models\User;

test('mass assignment excludes protected user attributes', function () {
    $user = new User([
        'name' => 'Superadmin',
        'email' => 'superadmin@jalara.dev',
        'email_verified_at' => '2026-01-01 00:00:00',
    ]);

    expect($user->getAttributes())->toBe([
        'name' => 'Superadmin',
        'email' => 'superadmin@jalara.dev',
    ]);
});
