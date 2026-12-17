<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class EnforceSecurityStamp
{
    public const string KEY = 'auth.security_stamp';

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $request->session()->get(self::KEY) !== $user->security_stamp) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login');
        }

        if (! $request->routeIs(
            'two-factor.login.store',
            'password.update',
            'two-factor.disable',
            'two-factor.regenerate-recovery-codes',
            'passkey.destroy',
        )) {
            return $next($request);
        }

        $stamp = $request->session()->get(self::KEY);

        try {
            return DB::transaction(function () use ($request, $next): Response {
                $response = $next($request);

                // The routing pipeline renders exceptions before the response returns here.
                throw_if(isset($response->exception) || $response->isClientError() || $response->isServerError(), HttpResponseException::class, $response);

                return $response;
            });
        } catch (HttpResponseException $exception) {
            $request->session()->put(self::KEY, $stamp);

            return $exception->getResponse();
        }
    }
}
