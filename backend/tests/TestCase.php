<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");
        $databaseUrl = $app['config']->get("database.connections.{$connection}.url");

        if (
            ! $app->environment('testing')
            || $connection !== 'mysql'
            || $database !== 'thesis_guidance_system_test'
            || (is_string($databaseUrl) && trim($databaseUrl) !== '')
        ) {
            throw new RuntimeException(
                'Tests stopped: database connection must be mysql/thesis_guidance_system_test in testing environment.'
            );
        }

        return $app;
    }
}
