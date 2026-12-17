<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class AssignRequestId
{
    public const string HEADER = 'X-Request-Id';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $this->assign($request);

        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }

    public function assign(Request $request): string
    {
        $supplied = $request->headers->all(self::HEADER);
        $id = $request->isFromTrustedProxy() && count($supplied) === 1 && Str::isUuid($supplied[0])
            ? $supplied[0]
            : Str::uuid()->toString();

        $request->attributes->set(self::HEADER, $id);
        Context::add('request_id', $id);

        return $id;
    }
}
