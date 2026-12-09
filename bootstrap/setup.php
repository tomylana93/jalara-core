<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Arr;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

$root = dirname(__DIR__);

if (! is_file($root.'/vendor/autoload.php')) {
    fwrite(STDERR, 'Install PHP dependencies with composer install before configuring the application.'.PHP_EOL);
    exit(1);
}

require $root.'/vendor/autoload.php';

if (! extension_loaded('pdo_pgsql')) {
    fwrite(STDERR, 'Enable the PHP pdo_pgsql extension before configuring the application.'.PHP_EOL);
    exit(1);
}

// Serialize environment initialization and key generation across setup runs.
$lock = @fopen($root.'/composer.lock', 'rb');

if ($lock === false || ! flock($lock, LOCK_EX)) {
    fwrite(STDERR, 'Restore a readable composer.lock before running setup.'.PHP_EOL);
    exit(1);
}

try {
    $app = require __DIR__.'/app.php';
    $externalKey = Env::getRepository()->has('APP_KEY');
    $cacheInstructions = 'Setup requires uncached configuration. Confirm the existing APP_KEY is present in .env or your environment, then run php artisan config:clear.';

    if (is_file($app->getCachedConfigPath())) {
        throw new RuntimeException($cacheInstructions);
    }

    if (Env::get('APP_ENV', 'local') !== 'local') {
        throw new RuntimeException('Setup requires APP_ENV=local. Use the deployment or testing workflow for other environments.');
    }

    $envPath = $app->environmentFilePath();

    if (! file_exists($envPath) && ! is_link($envPath)) {
        $example = @file_get_contents($root.'/.env.example');
        $permissions = umask(0077);
        $env = $example === false ? false : @fopen($envPath, 'xb');
        umask($permissions);

        if ($env === false) {
            throw new RuntimeException('Could not create .env. Check that .env.example exists and the project directory is writable.');
        }

        $written = fwrite($env, $example);
        fclose($env);

        if ($written !== strlen($example)) {
            unlink($envPath);
            throw new RuntimeException('Could not write .env. Check available disk space and try again.');
        }

        fwrite(STDOUT, 'Created .env from .env.example.'.PHP_EOL);
    }

    if (! is_file($envPath) || ! is_readable($envPath)) {
        throw new RuntimeException('Make sure .env points to a readable environment file.');
    }

    $app->beforeBootstrapping(LoadConfiguration::class, function (Application $app) use ($cacheInstructions): void {
        if (is_file($app->getCachedConfigPath())) {
            throw new RuntimeException($cacheInstructions);
        }
    });

    $app->make(Kernel::class)->bootstrap();

    if (! $app->isLocal()) {
        throw new RuntimeException('Setup requires APP_ENV=local. Use the deployment or testing workflow for other environments.');
    }

    $cipher = Config::string('app.cipher');
    $key = Config::get('app.key');
    $missingKey = $key === null || (is_string($key) && trim($key) === '');

    if ($missingKey && $externalKey) {
        throw new RuntimeException('The environment supplies a blank APP_KEY. Supply the existing key or unset the variable to use .env.');
    }

    if (! $missingKey) {
        $decoded = is_string($key) && str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;

        if (! is_string($decoded) || ! Encrypter::supported($decoded, $cipher)) {
            throw new RuntimeException('APP_KEY is invalid for the configured cipher. Restore the correct key in the environment or .env.');
        }
    }

    $connection = (new ConfigurationUrlParser)->parseConfiguration(Config::array('database.connections.pgsql'));
    $database = $connection['database'] ?? null;
    $testDatabase = Config::get('database.test_database');

    if (blank($database) || blank($connection['username'] ?? null) || blank($connection['host'] ?? null) || blank($connection['port'] ?? null)) {
        throw new RuntimeException('Set DB_DATABASE, DB_USERNAME, DB_HOST, and DB_PORT or provide a complete PostgreSQL DB_URL.');
    }

    if (! is_string($testDatabase) || trim($testDatabase) === '' || $database === $testDatabase) {
        throw new RuntimeException('Set DB_TEST_DATABASE to a dedicated PostgreSQL database different from the application database.');
    }

    if (Arr::hasAny($connection, ['connect_via_database', 'direct', 'read', 'write'])) {
        throw new RuntimeException('Local setup requires a direct connection to the application database. Remove database routing overrides from the local configuration.');
    }

    try {
        $connectedDatabase = DB::scalar('select current_database()', [], false);
    } catch (Exception) {
        throw new RuntimeException('Could not connect to PostgreSQL. Provision the application database and check its connection settings and credentials.');
    }

    if ($connectedDatabase !== $database) {
        throw new RuntimeException('The PostgreSQL connection resolved to a different database. Check DB_DATABASE and DB_URL.');
    }

    if ($missingKey) {
        $envPath = $app->environmentFilePath();

        if (is_link($envPath)) {
            throw new RuntimeException('Supply APP_KEY in the environment or in the target of the linked environment file.');
        }

        $key = 'base64:'.base64_encode(Encrypter::generateKey($cipher));
        $temporary = tempnam(dirname($envPath), '.env.setup.');

        if ($temporary === false) {
            throw new RuntimeException('Could not stage APP_KEY. Check permissions on the environment directory.');
        }

        try {
            File::copy($envPath, $temporary);
            Env::writeVariable('APP_KEY', $key, $temporary, overwrite: true);

            if ((Dotenv::parse(File::get($temporary))['APP_KEY'] ?? null) !== $key) {
                throw new RuntimeException('Could not set APP_KEY safely. Keep a single APP_KEY assignment in the environment file and retry.');
            }

            chmod($temporary, fileperms($envPath) & 0777);
            File::move($temporary, $envPath);
        } finally {
            File::delete($temporary);
        }

        fwrite(STDOUT, 'Generated APP_KEY.'.PHP_EOL);
    }

    fwrite(STDOUT, 'PostgreSQL application database verified. Run php artisan migrate when ready to apply schema changes.'.PHP_EOL);
} catch (InvalidArgumentException|RuntimeException|ErrorException $exception) {
    fwrite(STDERR, 'Setup failed. '.$exception->getMessage().PHP_EOL);
    exit(1);
} finally {
    fclose($lock);
}
