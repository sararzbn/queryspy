<?php

namespace QuerySpy\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use QuerySpy\QuerySpyServiceProvider;

/**
 * Base test case for the package's own test suite.
 *
 * Uses Orchestra Testbench to boot a minimal Laravel application with just
 * QuerySpy's service provider registered, so the tests can run standalone
 * (e.g. in CI) without a host application.
 */
abstract class TestCase extends Orchestra
{
    /**
     * Register the package's service provider in the test application.
     */
    protected function getPackageProviders($app): array
    {
        return [
            QuerySpyServiceProvider::class,
        ];
    }

    /**
     * Run everything against an in-memory SQLite database.
     */
    protected function defineEnvironment($app): void
    {
        // The dashboard route runs through the `web` middleware group, which
        // needs an application key for session/encryption. Set a fixed one.
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
    }
}
