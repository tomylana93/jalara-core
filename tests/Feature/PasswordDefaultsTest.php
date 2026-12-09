<?php

declare(strict_types=1);

use Illuminate\Validation\Rules\Password;

test('production requires strong, uncompromised passwords', function () {
    app()->detectEnvironment(fn (): string => 'production');

    expect(Password::defaults()->appliedRules())->toMatchArray([
        'min' => 12,
        'mixedCase' => true,
        'letters' => true,
        'numbers' => true,
        'symbols' => true,
        'uncompromised' => true,
    ]);
});

test('non-production environments keep the framework password defaults', function () {
    expect(Password::defaults()->appliedRules())->toMatchArray([
        'min' => 8,
        'mixedCase' => false,
        'uncompromised' => false,
    ]);
});
