<?php

declare(strict_types=1);

use App\Enums\Identity\UserStatus;
use App\Models\User;

test('mass assignment excludes protected user attributes', function () {
    $user = new User([
        'name' => 'Superadmin',
        'email' => 'superadmin@jalara.dev',
        'email_verified_at' => '2026-01-01 00:00:00',
        'status' => UserStatus::Suspended->value,
        'pending_email' => 'pending@example.com',
        'security_stamp' => 'injected',
    ]);

    expect($user->getAttributes())->toEqual([
        'status' => UserStatus::Active->value,
        'name' => 'Superadmin',
        'email' => 'superadmin@jalara.dev',
    ]);
});
