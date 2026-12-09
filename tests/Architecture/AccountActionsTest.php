<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Session;

arch('account actions are final readonly use cases with a handle method')
    ->expect('App\Actions\Account')
    ->toBeClasses()
    ->toBeFinal()
    ->toBeReadonly()
    ->toHaveMethod('handle');

arch('account actions stay transport-neutral')
    ->expect('App\Actions\Account')
    ->not->toUse([
        'Illuminate\Http',
        'Illuminate\Foundation\Http',
        'Illuminate\Routing',
        'Illuminate\Session',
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
    ]);
