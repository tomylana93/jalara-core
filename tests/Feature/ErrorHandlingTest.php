<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Illuminate\View\ViewException;
use Inertia\Support\SessionKey;
use Mockery\MockInterface;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->withHeader('X-Inertia-Version', resolve(HandleInertiaRequests::class)->version(request()) ?? '');
});

test('HTML errors return the Inertia error page with the original status and HTTP metadata', function (int $status) {
    Config::set('app.debug', false);
    Route::middleware('web')->get('/test-error', fn () => abort($status, 'Private exception detail', ['Retry-After' => '30']));

    get('/test-error', ['X-Inertia' => 'true'])
        ->assertStatus($status)
        ->assertHeader('X-Inertia', 'true')
        ->assertHeader('Retry-After', '30')
        ->assertJsonPath('component', 'Error')
        ->assertJsonPath('props.status', $status)
        ->assertJsonMissingPath('props.message');
})->with([403, 405, 429, 500, 503]);

test('unmatched routes and missing models return 404 with available shell context', function () {
    get('/unmatched-m3-1')->assertNotFound()->assertHeader('Content-Type', 'text/html; charset=utf-8');

    get('/unmatched-m3-1', ['X-Inertia' => 'true'])
        ->assertNotFound()
        ->assertJsonPath('component', 'Error')
        ->assertJsonPath('props.status', 404)
        ->assertJsonPath('props.auth.user', null);

    $user = User::factory()->create();
    Route::middleware(['web', 'auth'])->get('/test-user/{user}', fn (User $user): string => $user->name);

    actingAs($user)->get('/test-user/'.Str::uuid(), ['X-Inertia' => 'true'])
        ->assertNotFound()
        ->assertJsonPath('component', 'Error')
        ->assertJsonPath('props.auth.user.id', $user->id)
        ->assertJsonPath('encryptHistory', true);
});

test('JSON requests keep native errors and retry headers', function () {
    Config::set('app.debug', false);
    Route::get('/test-json', fn () => abort(429, 'Too many requests.', ['Retry-After' => '60']));
    Route::get('/test-json-server-error', fn () => throw new RuntimeException('Private exception detail'));

    getJson('/test-json')->assertTooManyRequests()
        ->assertHeader('Retry-After', '60')
        ->assertJsonPath('message', 'Too many requests.')
        ->assertJsonMissingPath('component');

    get('/api/anything-missing')->assertNotFound()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonMissingPath('component');

    getJson('/test-json-server-error')->assertInternalServerError()
        ->assertExactJson(['message' => 'Server Error']);
});

test('debug-mode server errors stay native', function () {
    Config::set('app.debug', true);
    Route::get('/test-debug', fn () => throw new RuntimeException('Local diagnostic message'));

    get('/test-debug', ['X-Inertia' => 'true'])->assertInternalServerError()
        ->assertHeaderMissing('X-Inertia')
        ->assertSee('Local diagnostic message');
});

test('a secondary render failure is reported and preserves the original response status', function () {
    Exceptions::fake();
    Vite::useHotFile(storage_path('framework/testing/vite-hot'))->useBuildDirectory('missing-error-build');
    Route::get('/test-render-failure', fn () => abort(503, 'Private exception detail', ['Retry-After' => '120']));
    Config::set('app.debug', false);
    get('/test-render-failure')->assertServiceUnavailable()
        ->assertHeader('Retry-After', '120')
        ->assertSee('Error 503')->assertDontSee('Private exception detail')
        ->assertDontSee('missing-error-build');
    Exceptions::assertReported(ViewException::class);
});

test('server error rendering does not resolve the user or disclose server details', function () {
    app()->instance('env', 'production');
    Config::set(['app.debug' => false, 'database.connections.pgsql.password' => 'private-config-sentinel']);
    Route::middleware('web')->get('/test-db-down', function (Request $request): never {
        $request->setUserResolver(fn () => throw new RuntimeException('User store unavailable'));

        throw new RuntimeException('Private database DSN private-config-sentinel');
    });

    $response = get('/test-db-down', ['X-Inertia' => 'true'])
        ->assertInternalServerError()
        ->assertJsonMissingPath('props.auth')
        ->assertJsonMissingPath('props.app')
        ->assertJsonMissingPath('flash')
        ->assertDontSee('Private database DSN')
        ->assertDontSee('private-config-sentinel')
        ->assertDontSee('ErrorHandlingTest.php');

    $id = $response->headers->get('X-Request-Id');
    expect(Str::isUuid($id))->toBeTrue();
    $response->assertJsonPath('props.reference', substr((string) $id, 0, 8));
});

test('an expired Inertia form redirects back with a toast', function () {
    $this->partialMock(PreventRequestForgery::class, function (MockInterface $mock): void {
        $mock->shouldAllowMockingProtectedMethods()->shouldReceive('runningUnitTests')->andReturnFalse();
    });

    $origin = route('login');
    $this->from($origin)->post(route('login.store'), ['_token' => 'expired'], ['X-Inertia' => 'true'])
        ->assertRedirect($origin)
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', [
            'type' => 'warning',
            'message' => 'The page expired. Please try again.',
        ]);

    $this->postJson(route('login.store'), ['_token' => 'expired'])->assertStatus(419);
});

test('expired requests without a previous URL and expired GETs use safe destinations', function () {
    Route::middleware('web')->match(['GET', 'POST'], '/test-expired', fn () => abort(419));

    post('/test-expired')->assertRedirect(route('login'));

    actingAs(User::factory()->create());
    get('/test-expired', ['Referer' => route('profile.edit')])->assertRedirect(route('dashboard'));
});
