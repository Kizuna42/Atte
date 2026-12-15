<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // RefreshDatabase runs migrate:fresh. Never let it target an application database.
        $driver = config('database.default');
        $connection = config("database.connections.$driver");
        $sqlite = $driver === 'sqlite' && $connection['database'] === ':memory:';
        $mysql = $driver === 'mysql' && $connection['database'] === 'atte_test'
            && getenv('ATTE_TEST_MYSQL') === '1';
        if (!$app->environment('testing') || !empty($connection['url']) || !($sqlite || $mysql)) {
            throw new \RuntimeException('Tests require in-memory SQLite or the dedicated atte_test MySQL database.');
        }

        return $app;
    }
}
