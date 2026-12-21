<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

function bootstrapCheckout(): string
{
    return sys_get_temp_dir().'/jalara-setup-'.getmypid();
}

beforeEach(function () {
    $checkout = bootstrapCheckout();

    File::deleteDirectory($checkout);

    File::ensureDirectoryExists($checkout.'/bootstrap/cache');

    foreach (['config', 'routes', 'vendor'] as $directory) {
        File::link(base_path($directory), $checkout.'/'.$directory);
    }

    foreach (['.env.example', 'composer.lock', 'bootstrap/app.php', 'bootstrap/providers.php', 'bootstrap/setup.php'] as $file) {
        File::copy(base_path($file), $checkout.'/'.$file);
    }
});

afterEach(function () {
    File::deleteDirectory(bootstrapCheckout());
});

/** @param array<string, string|false> $environment */
function runBootstrapSetup(array $environment = []): Process
{
    $connection = DB::connection();

    $process = new Process([PHP_BINARY, 'bootstrap/setup.php'], bootstrapCheckout(), $environment + [
        'APP_ENV' => 'local',
        'APP_KEY' => false,
        'APP_CONFIG_CACHE' => false,
        'APP_PACKAGES_CACHE' => false,
        'APP_SERVICES_CACHE' => false,
        'DB_HOST' => (string) $connection->getConfig('host'),
        'DB_PORT' => (string) $connection->getConfig('port'),
        'DB_DATABASE' => $connection->getDatabaseName(),
        'DB_TEST_DATABASE' => $connection->getDatabaseName().'_unused',
        'DB_USERNAME' => (string) $connection->getConfig('username'),
        'DB_PASSWORD' => (string) $connection->getConfig('password'),
        'DB_SSLMODE' => (string) $connection->getConfig('sslmode'),
        'DB_URL' => '',
    ]);

    $process->run();

    return $process;
}

test('setup initializes a fresh environment and preserves it on subsequent runs', function () {
    $firstRun = runBootstrapSetup();
    $initialized = File::get(bootstrapCheckout().'/.env');
    $variables = Dotenv::parse($initialized);

    expect($firstRun->getExitCode())->toBe(0)
        ->and($firstRun->getOutput())->toContain('Created .env', 'Generated APP_KEY', 'PostgreSQL application database verified')
        ->and($variables['APP_KEY'])->toMatch('/^base64:[A-Za-z0-9+\/]{43}=$/')
        ->and($variables['DB_DATABASE'])->toBe('');

    $nextRun = runBootstrapSetup();

    expect($nextRun->getExitCode())->toBe(0)
        ->and(File::get(bootstrapCheckout().'/.env'))->toBe($initialized)
        ->and(File::exists(bootstrapCheckout().'/database/database.sqlite'))->toBeFalse();
});

test('setup fills a missing or quoted blank key in an existing environment file', function (string $contents) {
    File::put(bootstrapCheckout().'/.env', $contents."APP_NAME=Custom\n");

    $process = runBootstrapSetup();
    $variables = Dotenv::parse(File::get(bootstrapCheckout().'/.env'));

    expect($process->getExitCode())->toBe(0)
        ->and($variables['APP_KEY'])->toStartWith('base64:')
        ->and($variables['APP_NAME'])->toBe('Custom');
})->with(['missing' => [''], 'quoted blank' => ["APP_KEY=\"\"\n"]]);

test('an environment-provided application key takes precedence over the file', function () {
    $contents = "APP_KEY=invalid-on-disk\nAPP_NAME=Custom\n";
    File::put(bootstrapCheckout().'/.env', $contents);

    $process = runBootstrapSetup(['APP_KEY' => str_repeat('a', 32)]);

    expect($process->getExitCode())->toBe(0)
        ->and(File::get(bootstrapCheckout().'/.env'))->toBe($contents);
});

test('setup rejects unusable configuration without changing the environment file', function (array $environment, string $message) {
    $contents = "APP_KEY=\nAPP_NAME=Custom\n";
    File::put(bootstrapCheckout().'/.env', $contents);

    $process = runBootstrapSetup($environment);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain($message)
        ->and(File::get(bootstrapCheckout().'/.env'))->toBe($contents);
})->with([
    'missing database' => [['DB_DATABASE' => ''], 'Set DB_DATABASE'],
    'invalid database driver' => [['DB_URL' => 'mysql://localhost/application'], 'must use PostgreSQL'],
    'unavailable PostgreSQL' => [['DB_HOST' => '127.0.0.1', 'DB_PORT' => '1'], 'Could not connect to PostgreSQL'],
    'missing test database' => [['DB_TEST_DATABASE' => ''], 'Set DB_TEST_DATABASE'],
    'invalid application key' => [['APP_KEY' => 'base64:invalid'], 'APP_KEY is invalid'],
    'blank external key' => [['APP_KEY' => ''], 'environment supplies a blank APP_KEY'],
    'production environment' => [['APP_ENV' => 'production'], 'Setup requires APP_ENV=local'],
]);

test('setup stops before editing files when cached configuration could hold the existing key', function () {
    $cachePath = bootstrapCheckout().'/bootstrap/cache/config.php';
    $cache = '<?php return '.var_export(['app' => ['key' => str_repeat('a', 32)]], true).';';
    File::put($cachePath, $cache);

    $process = runBootstrapSetup();

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('Setup requires uncached configuration')
        ->and(File::get($cachePath))->toBe($cache)
        ->and(File::exists(bootstrapCheckout().'/.env'))->toBeFalse();
});

test('setup rejects a custom cached configuration selected by the environment file', function () {
    $cachePath = bootstrapCheckout().'/bootstrap/cache/custom-config.php';
    $cache = '<?php return '.var_export(['app' => ['key' => str_repeat('a', 32)]], true).';';
    $contents = "APP_CONFIG_CACHE=bootstrap/cache/custom-config.php\nAPP_KEY=\n";
    File::put($cachePath, $cache);
    File::put(bootstrapCheckout().'/.env', $contents);

    $process = runBootstrapSetup();

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('Setup requires uncached configuration')
        ->and(File::get($cachePath))->toBe($cache)
        ->and(File::get(bootstrapCheckout().'/.env'))->toBe($contents);
});
