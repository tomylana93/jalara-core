<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Process\Process;

test('feature tests run on the dedicated PostgreSQL database', function () {
    $database = Config::string('database.test_database');

    if ($token = ParallelTesting::token()) {
        $database .= "_test_{$token}";
    }

    expect(DB::getDefaultConnection())->toBe('pgsql')
        ->and(array_keys(Config::array('database.connections')))->toBe(['pgsql'])
        ->and(DB::scalar('select current_database()'))->toBe($database);
});

test('unsupported database connections cannot be selected', function (string $connection) {
    expect(fn () => DB::connection($connection))->toThrow(InvalidArgumentException::class, "Database connection [{$connection}] not configured.");
})->with(['sqlite', 'mysql', 'mariadb', 'sqlsrv']);

test('unsafe testing database configuration stops application bootstrap', function (array $environment, string $message) {
    $process = new Process([PHP_BINARY, 'artisan', 'config:show', 'database.default'], base_path(), $environment + [
        'APP_ENV' => 'testing',
        'DB_DATABASE' => 'primary_database',
        'DB_TEST_DATABASE' => 'test_database',
        'DB_URL' => '',
    ]);

    expect($process->run())->toBe(1)
        ->and($process->getOutput())->toContain($message);
})->with([
    'missing test database' => [['DB_TEST_DATABASE' => 'null'], 'Set DB_TEST_DATABASE'],
    'empty test database' => [['DB_TEST_DATABASE' => ''], 'Set DB_TEST_DATABASE'],
    'missing primary name' => [['DB_DATABASE' => ''], 'identify the primary database'],
    'primary database name' => [['DB_TEST_DATABASE' => 'primary_database'], 'must be different from the primary database'],
    'parallel test database collision' => [['DB_DATABASE' => 'test_database_test_1', 'LARAVEL_PARALLEL_TESTING' => '1'], 'must be different from the primary database'],
    'primary database URL' => [['DB_URL' => 'postgresql://127.0.0.1/test_database'], 'must be different from the primary database'],
    'primary database URL query' => [['DB_URL' => 'postgresql://127.0.0.1/other?database=test_database'], 'must be different from the primary database'],
    'unsupported URL driver' => [['DB_URL' => 'mysql://127.0.0.1/other'], 'must use PostgreSQL'],
    'PostgreSQL pool database' => [['DB_URL' => 'postgresql://127.0.0.1/other?connect_via_database=primary_database'], 'database routing overrides'],
    'PostgreSQL direct connection' => [['DB_URL' => 'postgresql://127.0.0.1/other?direct%5Bdatabase%5D=primary_database'], 'database routing overrides'],
    'unsupported routing driver' => [['DB_URL' => 'postgresql://127.0.0.1/other?direct%5Bdriver%5D=mysql'], 'routing endpoints must use PostgreSQL'],
]);

test('configured read and write endpoints must use PostgreSQL', function () {
    Config::set('database.connections.pgsql.write', ['driver' => 'mysql']);

    expect(fn () => new AppServiceProvider(app())->register())
        ->toThrow(RuntimeException::class, 'Database routing endpoints must use PostgreSQL.');
});

test('a cached production configuration stops test application bootstrap', function () {
    $cache = tmpfile();

    throw_if($cache === false, RuntimeException::class, 'Could not create a temporary configuration cache.');

    try {
        fwrite($cache, '<?php return '.var_export([
            'app' => [
                'env' => 'production',
                'providers' => ServiceProvider::defaultProviders()->merge([AppServiceProvider::class])->toArray(),
            ],
        ], true).';');

        $process = new Process([PHP_BINARY, 'artisan', 'config:show', 'database.default'], base_path(), [
            'APP_ENV' => 'testing',
            'APP_CONFIG_CACHE' => stream_get_meta_data($cache)['uri'] ?? throw new RuntimeException('Could not locate the temporary configuration cache.'),
        ]);

        expect($process->run())->toBe(1)
            ->and($process->getOutput())->toContain('Clear cached Laravel configuration before running tests.');
    } finally {
        fclose($cache);
    }
});
