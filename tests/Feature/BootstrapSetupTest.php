<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->checkout = sys_get_temp_dir().'/jalara-setup-'.Str::uuid();

    File::ensureDirectoryExists($this->checkout.'/bootstrap/cache');

    foreach (['config', 'routes', 'vendor'] as $directory) {
        File::link(base_path($directory), $this->checkout.'/'.$directory);
    }

    foreach (['.env.example', 'composer.lock', 'bootstrap/app.php', 'bootstrap/providers.php', 'bootstrap/setup.php'] as $file) {
        File::copy(base_path($file), $this->checkout.'/'.$file);
    }
});

afterEach(function () {
    File::deleteDirectory($this->checkout);
});

/** @param array<string, string|false> $environment */
function runBootstrapSetup(string $checkout, array $environment = []): Process
{
    $connection = DB::connection();

    $process = new Process([PHP_BINARY, 'bootstrap/setup.php'], $checkout, $environment + [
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
    $firstRun = runBootstrapSetup($this->checkout);
    $initialized = File::get($this->checkout.'/.env');
    $variables = Dotenv::parse($initialized);

    expect($firstRun->getExitCode())->toBe(0)
        ->and($firstRun->getOutput())->toContain('Created .env', 'Generated APP_KEY', 'PostgreSQL application database verified')
        ->and($variables['APP_KEY'])->toMatch('/^base64:[A-Za-z0-9+\/]{43}=$/')
        ->and($variables['DB_DATABASE'])->toBe('');

    $nextRun = runBootstrapSetup($this->checkout);

    expect($nextRun->getExitCode())->toBe(0)
        ->and(File::get($this->checkout.'/.env'))->toBe($initialized)
        ->and(File::exists($this->checkout.'/database/database.sqlite'))->toBeFalse();
});

test('setup fills a missing or quoted blank key in an existing environment file', function (string $contents) {
    File::put($this->checkout.'/.env', $contents."APP_NAME=Custom\n");

    $process = runBootstrapSetup($this->checkout);
    $variables = Dotenv::parse(File::get($this->checkout.'/.env'));

    expect($process->getExitCode())->toBe(0)
        ->and($variables['APP_KEY'])->toStartWith('base64:')
        ->and($variables['APP_NAME'])->toBe('Custom');
})->with(['missing' => [''], 'quoted blank' => ["APP_KEY=\"\"\n"]]);

test('an environment-provided application key takes precedence over the file', function () {
    $contents = "APP_KEY=invalid-on-disk\nAPP_NAME=Custom\n";
    File::put($this->checkout.'/.env', $contents);

    $process = runBootstrapSetup($this->checkout, ['APP_KEY' => str_repeat('a', 32)]);

    expect($process->getExitCode())->toBe(0)
        ->and(File::get($this->checkout.'/.env'))->toBe($contents);
});

test('setup rejects unusable configuration without changing the environment file', function (array $environment, string $message) {
    $contents = "APP_KEY=\nAPP_NAME=Custom\n";
    File::put($this->checkout.'/.env', $contents);

    $process = runBootstrapSetup($this->checkout, $environment);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain($message)
        ->and(File::get($this->checkout.'/.env'))->toBe($contents);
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
    $cachePath = $this->checkout.'/bootstrap/cache/config.php';
    $cache = '<?php return '.var_export(['app' => ['key' => str_repeat('a', 32)]], true).';';
    File::put($cachePath, $cache);

    $process = runBootstrapSetup($this->checkout);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('Setup requires uncached configuration')
        ->and(File::get($cachePath))->toBe($cache)
        ->and(File::exists($this->checkout.'/.env'))->toBeFalse();
});

test('setup rejects a custom cached configuration selected by the environment file', function () {
    $cachePath = $this->checkout.'/bootstrap/cache/custom-config.php';
    $cache = '<?php return '.var_export(['app' => ['key' => str_repeat('a', 32)]], true).';';
    $contents = "APP_CONFIG_CACHE=bootstrap/cache/custom-config.php\nAPP_KEY=\n";
    File::put($cachePath, $cache);
    File::put($this->checkout.'/.env', $contents);

    $process = runBootstrapSetup($this->checkout);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('Setup requires uncached configuration')
        ->and(File::get($cachePath))->toBe($cache)
        ->and(File::get($this->checkout.'/.env'))->toBe($contents);
});
