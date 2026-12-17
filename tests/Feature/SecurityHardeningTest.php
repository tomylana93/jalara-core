<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Contracts\Session\Session;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Process\Process;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('global security headers cover guest, authenticated, error and health responses', function () {
    foreach ([get(route('login')), get('/missing-security-test'), get('/up'), actingAs(User::factory()->create())->get(route('dashboard'))] as $response) {
        $response
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), publickey-credentials-get=(self), publickey-credentials-create=(self)')
            ->assertHeader('Content-Security-Policy');
    }
});

test('requests rejected before routing still receive security headers and a request ID', function () {
    get('/'.rawurlencode("\xff"), ['X-Inertia' => 'true'])
        ->assertBadRequest()
        ->assertHeader('X-Request-Id')
        ->assertHeader('Content-Security-Policy')
        ->assertJsonPath('props.status', 400);
});

test('CSP shares a fresh nonce with the Blade scripts and permits only the hot dev origin locally', function () {
    $page = get(route('login'))->assertOk();
    $policy = $page->headers->get('Content-Security-Policy');
    expect($policy)->toMatch("/script-src 'self' 'nonce-[^']+'/")->toContain("frame-ancestors 'none'");

    $nonce = Vite::cspNonce();
    expect($policy)->toContain("'nonce-{$nonce}'");
    $page->assertSeeHtml('<script nonce="'.$nonce.'">')->assertSeeHtml('<style nonce="'.$nonce.'">')->assertSeeHtml('<meta name="csp-nonce" content="'.$nonce.'">');

    expect(get(route('login'))->headers->get('Content-Security-Policy'))->not->toBe($policy);

});

test('only a valid local Vite hot file adds dev server origins to CSP', function () {
    $public = sys_get_temp_dir().'/jalara-csp-'.Str::uuid();
    File::makeDirectory($public);

    try {
        app()->usePublicPath($public);
        app()->instance('env', 'local');

        expect(get('/up')->headers->get('Content-Security-Policy'))->toContain("connect-src 'self';");

        File::put(public_path('hot'), 'https://vite.example.test:5173/hmr');
        $policy = get('/up')->headers->get('Content-Security-Policy');
        expect(substr_count((string) $policy, 'https://vite.example.test:5173 wss://vite.example.test:5173'))->toBe(3);

        File::put(public_path('hot'), 'invalid');
        expect(get('/up')->headers->get('Content-Security-Policy'))->toContain("connect-src 'self';");
    } finally {
        File::deleteDirectory($public);
    }
});

test('HSTS is only sent over secure connections in production', function () {
    get('https://localhost/up')->assertHeaderMissing('Strict-Transport-Security');

    app()->instance('env', 'production');
    get('http://localhost/up')->assertHeaderMissing('Strict-Transport-Security');
    get('https://localhost/up')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

test('maintenance responses receive headers without request session data', function () {
    Config::set('app.debug', false);
    $this->partialMock(PreventRequestsDuringMaintenance::class)
        ->shouldReceive('handle')->andThrow(new HttpException(503, 'Unavailable', null, ['Retry-After' => '90']));

    get('/up', ['X-Inertia' => 'true'])->assertServiceUnavailable()
        ->assertHeader('Content-Security-Policy')
        ->assertHeader('X-Request-Id')
        ->assertHeader('Retry-After', '90')
        ->assertJsonPath('props', ['status' => 503]);
});

test('trusted proxies can supply valid request IDs and other IDs are regenerated', function () {
    $id = Str::uuid()->toString();
    Route::get('/test-request-id', fn () => response()->json(['id' => Context::get('request_id')]));
    $untrusted = get('/test-request-id', ['X-Request-Id' => $id]);
    $generated = $untrusted->headers->get('X-Request-Id');
    expect(Str::isUuid($generated))->toBeTrue()->and($generated)->not->toBe($id);
    $untrusted->assertJsonPath('id', $generated);

    TrustProxies::at(['127.0.0.1']);

    try {
        get('/test-request-id', ['X-Request-Id' => $id])->assertHeader('X-Request-Id', $id)->assertJsonPath('id', $id);
        $invalid = get('/test-request-id', ['X-Request-Id' => 'invalid'])->headers->get('X-Request-Id');
        expect(Str::isUuid($invalid))->toBeTrue();
    } finally {
        TrustProxies::flushState();
    }
});

test('sensitive pages opt out of caching and route overrides are preserved', function () {
    Route::middleware(['web', 'auth', 'cache.headers:private;max_age=60'])->get('/test-cache', fn () => response('ok')
        ->header('X-Frame-Options', 'SAMEORIGIN'));

    expect(get(route('login'))->headers->get('Cache-Control'))->toContain('no-store')
        ->and(get(route('password.request'))->headers->get('Cache-Control'))->toContain('no-store');

    actingAs(User::factory()->create())->get(route('dashboard'), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => resolve(HandleInertiaRequests::class)->version(request()) ?? '',
    ])
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('encryptHistory', true);

    get('/test-cache')->assertHeader('Cache-Control', 'max-age=60, private')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

test('successful login renews the session and logout invalidates it before clearing browser history', function () {
    $user = User::factory()->create();
    $this->withSession(['old-data' => 'keep until logout']);
    $session = resolve(Session::class);
    $original = $session->getId();

    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $loggedIn = $session->getId();
    expect($loggedIn)->not->toBe($original);

    post(route('logout'))->assertRedirect(route('home'))
        ->assertSessionMissing('old-data')
        ->assertSessionHas(SessionKey::CLEAR_HISTORY, true);

    expect($session->getId())->not->toBe($loggedIn);
});

test('newly throttled endpoints reject requests above their limit', function (string $method, string $name, int $limit) {
    $parameters = [];
    if ($limit === 6) {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        if ($name === 'passkey.destroy') {
            $parameters['passkey'] = '0';
        }
    }

    $url = route($name, $parameters);

    for ($attempt = 0; $attempt < $limit; $attempt++) {
        $response = $this->json($method, $url);
        expect($response->status())->not->toBe(429);
        $response->assertHeader('X-RateLimit-Limit', (string) $limit);
    }

    $this->json($method, $url)->assertTooManyRequests()->assertHeader('Retry-After');
})->with([
    ['POST', 'password.email', 5],
    ['POST', 'password.update', 5],
    ['POST', 'register.store', 5],
    ['POST', 'two-factor.enable', 6],
    ['POST', 'two-factor.confirm', 6],
    ['DELETE', 'two-factor.disable', 6],
    ['POST', 'two-factor.regenerate-recovery-codes', 6],
    ['DELETE', 'passkey.destroy', 6],
    ['PATCH', 'profile.update', 6],
]);

test('production defaults to secure cookies and refuses debug at bootstrap', function () {
    $environment = ['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'DB_DATABASE' => 'isolated_config_test', 'DB_URL' => ''];
    $command = [PHP_BINARY, 'artisan', 'config:show', 'session.secure', '--no-interaction'];
    $default = new Process($command, base_path(), $environment + ['SESSION_SECURE_COOKIE' => false]);

    expect($default->run())->toBe(0)->and($default->getOutput())->toContain('true');

    $override = new Process($command, base_path(), $environment + ['SESSION_SECURE_COOKIE' => 'false']);
    expect($override->run())->toBe(0)->and($override->getOutput())->toContain('false');

    $debug = new Process($command, base_path(), array_replace($environment, ['APP_DEBUG' => 'true']));
    expect($debug->run())->toBe(1)->and($debug->getOutput())->toContain('Disable APP_DEBUG in production.');
});

test('refusing to boot in production disables debug rendering for the boot failure', function () {
    app()->instance('env', 'production');
    Config::set('app.debug', true);

    expect(fn () => new AppServiceProvider(app())->register())
        ->toThrow(RuntimeException::class, 'Disable APP_DEBUG in production.')
        ->and(Config::boolean('app.debug'))->toBeFalse();
});

test('the password reset limiter lets validation reject malformed email input', function () {
    $this->postJson(route('password.email'), ['email' => ['invalid']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email')
        ->assertHeader('X-RateLimit-Limit', '5');
});
