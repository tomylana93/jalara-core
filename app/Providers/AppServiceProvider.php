<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\ActiveUserProvider;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Hashing\HashManager;
use Illuminate\Support\Arr;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $testing = $this->app->runningUnitTests();

        throw_if($this->app->configurationIsCached() && ($testing || Env::get('APP_ENV') === 'testing'), RuntimeException::class, 'Clear cached Laravel configuration before running tests.');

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
