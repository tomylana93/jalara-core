<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class AddSecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        return $this->apply($request, $next($request));
    }

    public function apply(Request $request, Response $response): Response
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-Frame-Options' => 'DENY',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), publickey-credentials-get=(self), publickey-credentials-create=(self)',
            'Content-Security-Policy' => $this->contentSecurityPolicy(),
        ];

        if ($request->isSecure() && app()->isProduction()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        $route = $request->route();
        $middleware = collect($route?->gatherMiddleware())->filter(fn (mixed $entry): bool => is_string($entry))
            ->map(fn (string $entry): string => Str::before($entry, ':'));

        if ($middleware->doesntContain('cache.headers') && (
            $middleware->intersect(['auth', 'guest'])->isNotEmpty()
            || (Auth::hasResolvedGuards() && Auth::hasUser())
            || $request->cookies->has(config('session.cookie'))
        )) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $nonce = Vite::cspNonce();
        $dev = $this->developmentSources();

        return "default-src 'self'; script-src 'self' 'nonce-{$nonce}'{$dev}; style-src 'self' 'unsafe-inline'{$dev}; "
            ."img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'{$dev}; object-src 'none'; "
            ."base-uri 'self'; form-action 'self'; frame-ancestors 'none'";
    }

    private function developmentSources(): string
    {
        $hot = public_path('hot');
        if (! app()->isLocal() || ! is_file($hot)) {
            return '';
        }

        $url = parse_url(trim(@file_get_contents($hot) ?: ''));
        $host = $url['host'] ?? '';
        $scheme = $url['scheme'] ?? '';

        if (! in_array($scheme, ['http', 'https'], true) || ! preg_match('/\A(?:[a-z0-9.-]+|\[[a-f0-9:]+\])\z/i', $host)) {
            return '';
        }

        $authority = $host.(isset($url['port']) ? ':'.$url['port'] : '');
        $websocket = $scheme === 'https' ? 'wss' : 'ws';

        return " {$scheme}://{$authority} {$websocket}://{$authority}";
    }
}
