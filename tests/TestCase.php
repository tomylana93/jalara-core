<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        throw_if(DB::scalar('select current_database()', [], false) !== Config::get('database.test_database'), RuntimeException::class, 'The PostgreSQL connection must resolve to DB_TEST_DATABASE before running tests.');

        return $app;
    }
}
