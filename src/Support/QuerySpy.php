<?php

namespace QuerySpy\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class QuerySpy
{
    public static function allowsQuery(string $connection): bool
    {
        $allowedConnections = config('queryspy.connections.include', []);
        $excludedConnections = config('queryspy.connections.exclude', []);
        if (in_array($connection, $excludedConnections, true) || ($allowedConnections && !in_array($connection, $allowedConnections, true))) {
            return false;
        }

        $route = Route::current();
        $include = config('queryspy.routes.include', []);
        $exclude = config('queryspy.routes.exclude', []);
        if (!$route) {
            return empty($include);
        }

        $uri = ltrim($route->uri(), '/');
        foreach ($exclude as $pattern) {
            if (Str::is(ltrim($pattern, '/'), $uri)) {
                return false;
            }
        }

        foreach ($include as $pattern) {
            if (Str::is(ltrim($pattern, '/'), $uri)) {
                return true;
            }
        }

        return empty($include);
    }

    /**
     * Determine whether QuerySpy should currently be capturing queries,
     * based on the master switch and the allowed environments.
     */
    public static function isEnabled(?string $environment = null): bool
    {
        if (!config('queryspy.enabled', true)) {
            return false;
        }

        $allowed = config('queryspy.environments', []);

        // An empty list means "capture in every environment".
        if (empty($allowed)) {
            return true;
        }

        $environment = $environment ?? app()->environment();

        return in_array($environment, $allowed, true);
    }
}
