<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Spatie\Permission\Traits\HasRoles;

arch('only the user model consumes the Spatie role trait')
    ->expect('App')
    ->not->toUse(HasRoles::class)
    ->ignoring(User::class);

test('authorization uses catalog gates and role grants', function () {
    expect(class_uses_recursive(User::class))->toContain(HasRoles::class);

    $root = dirname(__DIR__, 3);
    $filesystem = new Filesystem;

    foreach (['app', 'routes'] as $directory) {
        foreach ($filesystem->allFiles($root.'/'.$directory) as $file) {
            $source = php_strip_whitespace($file->getPathname());

            expect($source)->not->toMatch('/\b(?:Gate\s*::\s*before|(?:->|::)\s*(?:hasRole|givePermissionTo|syncPermissions|revokePermissionTo))\s*\(/i')
                ->and($source)->not->toMatch('/[\x27\x22](?:role|permission|role_or_permission):/');
        }
    }
});
