<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = DB::connection();

        if (! $app->environment('testing')
            || $connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'kopihub_test'
            || $connection->getConfig('username') !== 'kopihub_test') {
            throw new RuntimeException('Database tests require PostgreSQL and the dedicated kopihub_test database and role.');
        }

        $pdo = $connection->getPdo();
        $server = $connection->selectOne('select current_database() as database_name, current_user as role_name');

        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql'
            || $server?->database_name !== 'kopihub_test'
            || $server?->role_name !== 'kopihub_test') {
            throw new RuntimeException('The connected PostgreSQL server did not confirm the dedicated test database and role.');
        }

        return $app;
    }
}
