<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\ActiveUserProvider;
use App\Enums\Identity\Permission;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\AssignRequestId;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Hashing\HashManager;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Inertia\Support\Header;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $testing = $this->app->runningUnitTests();

        throw_if($this->app->configurationIsCached() && ($testing || Env::get('APP_ENV') === 'testing'), RuntimeException::class, 'Clear cached Laravel configuration before running tests.');

        if ($this->app->isProduction() && Config::boolean('app.debug', false)) {
            Config::set('app.debug', false);

            throw new RuntimeException('Disable APP_DEBUG in production.');
        }

        $connection = Config::array('database.connections.pgsql');
        $effectiveConnection = (new ConfigurationUrlParser)->parseConfiguration($connection);

        throw_if(($effectiveConnection['driver'] ?? null) !== 'pgsql', RuntimeException::class, 'The database connection must use PostgreSQL. Check DB_URL.');

        foreach (Arr::dot(Arr::only($effectiveConnection, ['read', 'write', 'direct'])) as $key => $value) {
            throw_if(str_ends_with($key, '.driver') && $value !== 'pgsql', RuntimeException::class, 'Database routing endpoints must use PostgreSQL. Check DB_URL.');
        }

        if ($testing) {
            $connection = $this->testDatabaseConnection($connection, $effectiveConnection);
        }

        // Laravel merges its default connections into the application's database config.
        Config::set([
            'database.default' => 'pgsql',
            'database.connections' => ['pgsql' => $connection],
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthentication();

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->checkPermissionTo($permission->value));
        }

        Inertia::handleExceptionsUsing($this->renderError(...));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Register the user provider that only resolves active accounts.
     */
    protected function configureAuthentication(): void
    {
        Auth::provider('active-eloquent', fn (Application $app, array $config): ActiveUserProvider => new ActiveUserProvider(
            $app->make(HashManager::class),
            $config['model'],
        ));
    }

    private function renderError(ExceptionResponse $error): Response
    {
        $request = $error->request;
        $status = $error->statusCode();
        $early = ! $request->attributes->has(AssignRequestId::HEADER);

        if ($early) {
            resolve(AssignRequestId::class)->assign($request);
            Vite::useCspNonce();
        }

        $response = $error->response;

        if (! $request->is('api/*') && ! $request->expectsJson()
            && $status >= 400 && ! in_array($status, [401, 409, 422], true)
            && ($status < 500 || ! Config::boolean('app.debug'))) {
            $reference = $status === 500 ? Str::substr($request->attributes->getString(AssignRequestId::HEADER), 0, 8) : null;

            try {
                $response = $this->renderHtmlError($error, $reference);
            } catch (Throwable $exception) {
                rescue(fn () => report($exception), report: false);

                $response = response()->view('errors.minimal', ['status' => $status, 'reference' => $reference], $status);
            }

            if ($status !== 419 || ! $response->isRedirection()) {
                foreach ($error->response->headers->all() as $name => $values) {
                    if (! in_array($name, ['content-type', 'content-length', 'cache-control'], true) && ! $response->headers->has($name)) {
                        $response->headers->set($name, $values);
                    }
                }

                $response->setVary(Header::INERTIA, false);
            }

            $response->prepare($request);
        }

        if ($early) {
            $response->headers->set(AssignRequestId::HEADER, $request->attributes->getString(AssignRequestId::HEADER));
            resolve(AddSecurityHeaders::class)->apply($request, $response);
        }

        return $response;
    }

    private function renderHtmlError(ExceptionResponse $error, ?string $reference): Response
    {
        $request = $error->request;
        $status = $error->statusCode();

        if ($status === 419) {
            $fallback = route($request->user() ? 'dashboard' : 'login');
            $previous = url()->previous($fallback);

            if ($request->hasSession()) {
                Inertia::flash('toast', ['type' => 'warning', 'message' => 'The page expired. Please try again.']);
            }

            return redirect()->to(
                ! $request->isMethodSafe() && str_starts_with($previous, $request->getSchemeAndHttpHost().'/') ? $previous : $fallback,
                303,
            );
        }

        if ($status < 500) {
            return $error->render('Error', ['status' => $status])->withSharedData()->toResponse($request);
        }

        Inertia::flushShared();
        Inertia::encryptHistory(false);

        $props = ['status' => $status];
        if ($reference !== null) {
            $props['reference'] = $reference;
        }

        // Inertia also pulls flash data while rendering, so use a request without a session.
        return Inertia::render('Error', $props)
            ->toResponse(Request::createFromBase($request))
            ->setStatusCode($status);
    }

    /**
     * @param  array<string, mixed>  $connection
     * @param  array<string, mixed>  $effectiveConnection
     * @return array<string, mixed>
     */
    private function testDatabaseConnection(array $connection, array $effectiveConnection): array
    {
        $testDatabase = Config::get('database.test_database');
        $primaryDatabase = $effectiveConnection['database'] ?? null;

        throw_if(! is_string($primaryDatabase) || trim($primaryDatabase) === '', RuntimeException::class, 'Set DB_DATABASE or a PostgreSQL DB_URL to identify the primary database before running tests.');

        throw_if(! is_string($testDatabase) || trim($testDatabase) === '', RuntimeException::class, 'Set DB_TEST_DATABASE to a dedicated PostgreSQL database before running tests.');

        $parallel = Env::get('LARAVEL_PARALLEL_TESTING');

        foreach ([$connection['database'] ?? null, $primaryDatabase] as $database) {
            throw_if($testDatabase === $database || ($parallel && is_string($database) && str_starts_with($database, $testDatabase.'_test_')), RuntimeException::class, 'DB_TEST_DATABASE must be different from the primary database, including any parallel test databases.');
        }

        throw_if(Arr::hasAny($effectiveConnection, ['connect_via_database', 'direct', 'read', 'write']), RuntimeException::class, 'The PostgreSQL test connection cannot use database routing overrides.');

        unset($effectiveConnection['url']);
        $effectiveConnection['database'] = $testDatabase;

        return $effectiveConnection;
    }
}
