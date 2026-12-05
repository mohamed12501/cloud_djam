<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The only database the test suite is allowed to touch.
     */
    private const TEST_DATABASE = 'djam_test';

    public function createApplication()
    {
        $app = parent::createApplication();

        // Safety guard: RefreshDatabase drops every table. Refuse to continue unless the
        // active connection points at the isolated test database (e.g. a stale
        // "config:cache" could otherwise make tests hit the development database).
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($app->configurationIsCached() || $database !== self::TEST_DATABASE) {
            throw new RuntimeException(sprintf(
                'Refusing to run tests: expected database "%s" but got "%s" (config cached: %s). Run "php artisan config:clear".',
                self::TEST_DATABASE,
                $database,
                $app->configurationIsCached() ? 'yes' : 'no',
            ));
        }

        return $app;
    }
}
