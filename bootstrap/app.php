<?php

declare(strict_types=1);

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnforceSecurityStamp;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ThrottleFortifyRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['session_password']);
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Trust forwarding headers first, then cover responses that bypass routing.
        $global = $middleware->getGlobalMiddleware();
        $afterProxy = (int) array_search(HandleCors::class, $global, true);
        $middleware->use(array_slice($global, 0, $afterProxy));
        $middleware->append([AssignRequestId::class, AddSecurityHeaders::class, ...array_slice($global, $afterProxy)]);

        $middleware->appendToPriorityList(StartSession::class, EnforceSecurityStamp::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, ThrottleFortifyRequests::class);

        $middleware->web(append: [
            EnforceSecurityStamp::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['session_password']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
