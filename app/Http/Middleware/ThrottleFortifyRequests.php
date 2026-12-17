<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

final readonly class ThrottleFortifyRequests
{
    public function __construct(private ThrottleRequests $throttle) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $limiter = match ([$request->method(), $request->route()?->getName()]) {
            ['POST', 'password.email'], ['POST', 'password.update'] => 'password-reset',
            ['POST', 'register.store'] => 'registration',
            ['POST', 'two-factor.enable'], ['POST', 'two-factor.confirm'],
            ['DELETE', 'two-factor.disable'], ['POST', 'two-factor.regenerate-recovery-codes'],
            ['DELETE', 'passkey.destroy'] => 'account-write',
            default => null,
        };

        return $limiter === null ? $next($request) : $this->throttle->handle($request, $next, $limiter);
    }
}
