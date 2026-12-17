<?php

declare(strict_types=1);

use App\Actions\Account\DeactivateAccount;
use App\Actions\Account\UpdatePassword;
use App\Actions\Account\UpdateProfile;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Requests\Account\DeactivateAccountRequest;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Session;

test('concrete application actions declare a public typed instance handle', function () {
    $actions = dirname(__DIR__, 2).'/app/Actions';

    foreach ((new Filesystem)->allFiles($actions) as $file) {
        $path = $file->getRelativePathname();

        if ($file->getExtension() !== 'php' || str_starts_with($path, 'Fortify/')) {
            continue;
        }

        $name = 'App\\Actions\\'.str_replace('/', '\\', substr($path, 0, -4));

        if (interface_exists($name) || trait_exists($name) || enum_exists($name)) {
            continue;
        }

        expect(class_exists($name))->toBeTrue('Expected a PSR-4 Action class at '.$path);

        if (! class_exists($name)) {
            continue;
        }

        $class = new ReflectionClass($name);

        if ($class->isAbstract()) {
            continue;
        }

        expect($class->isFinal())->toBeTrue($class->name)
            ->and($class->isReadOnly())->toBeTrue($class->name)
            ->and($class->hasMethod('handle'))->toBeTrue($class->name);

        $handle = $class->getMethod('handle');

        expect($handle->getDeclaringClass()->name)->toBe($class->name)
            ->and($handle->isPublic())->toBeTrue($class->name)
            ->and($handle->isStatic())->toBeFalse($class->name)
            ->and($handle->hasReturnType())->toBeTrue($class->name);

        foreach ($handle->getParameters() as $parameter) {
            expect($parameter->hasType())->toBeTrue($class->name.'::$'.$parameter->name);
        }
    }
});

arch('application actions stay transport-neutral and use explicit identity')
    ->expect('App\Actions')
    ->not->toUse([
        'App\Auth',
        'App\Http',
        AuthManager::class,
        Factory::class,
        Guard::class,
        StatefulGuard::class,
        'Illuminate\Contracts\Session',
        'Illuminate\Http',
        'Illuminate\Foundation\Http',
        'Illuminate\Routing',
        'Illuminate\Session',
        'Symfony\Component\HttpFoundation',
        'Symfony\Component\HttpKernel\Exception',
        Auth::class,
        Request::class,
        Session::class,
        Redirect::class,
        Response::class,
        'Inertia',
        'auth',
        'request',
        'session',
        'redirect',
        'back',
        'response',
        'to_route',
        'abort',
        'abort_if',
        'abort_unless',
    ])
    ->ignoring('App\Actions\Fortify');

arch('models and domain rules do not reach into transport or application workflows')
    ->expect(['App\Models', 'App\Enums', 'App\Rules'])
    ->not->toUse([
        'App\Actions',
        'App\Http',
        'Illuminate\Foundation\Http',
        'Illuminate\Http',
        'Illuminate\Routing',
        'Symfony\Component\HttpFoundation',
        'Inertia',
        Request::class,
        Redirect::class,
        Response::class,
        'request',
        'redirect',
        'back',
        'response',
        'to_route',
        'abort',
        'abort_if',
        'abort_unless',
    ]);

test('account actions preserve their exact input and result contracts', function (string $action, array $signature) {
    $handle = new ReflectionMethod($action, 'handle');

    expect((string) $handle->getReturnType())->toBe('void')
        ->and($handle->returnsReference())->toBeFalse()
        ->and($handle->getNumberOfRequiredParameters())->toBe(count($signature))
        ->and($handle->getNumberOfParameters())->toBe(count($signature));

    foreach ($handle->getParameters() as $index => $parameter) {
        expect([
            $parameter->name,
            (string) $parameter->getType(),
            $parameter->getAttributes(SensitiveParameter::class) !== [],
        ])->toBe($signature[$index])
            ->and($parameter->isPassedByReference())->toBeFalse()
            ->and($parameter->isVariadic())->toBeFalse();
    }
})->with([
    'update profile' => [UpdateProfile::class, [
        ['actor', User::class, false],
        ['name', 'string', false],
        ['email', 'string', false],
    ]],
    'update password' => [UpdatePassword::class, [
        ['actor', User::class, false],
        ['currentPassword', 'string', true],
        ['newPassword', 'string', true],
    ]],
    'deactivate account' => [DeactivateAccount::class, [
        ['actor', User::class, false],
        ['password', 'string', true],
    ]],
]);

test('account mutation controllers take their operation-specific form request', function (string $controller, string $operation, string $request) {
    $parameters = new ReflectionMethod($controller, $operation)->getParameters();

    expect((string) ($parameters[0] ?? null)?->getType())->toBe($request);
})->with([
    'update profile' => [ProfileController::class, 'update', UpdateProfileRequest::class],
    'update password' => [SecurityController::class, 'update', UpdatePasswordRequest::class],
    'deactivate account' => [ProfileController::class, 'deactivate', DeactivateAccountRequest::class],
]);
