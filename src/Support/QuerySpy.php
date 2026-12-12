<?php

namespace QuerySpy\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class QuerySpy
{
    public static function shouldCaptureRequestQuery(): bool
    {
        if (!Route::current()) {
            return true;
        }

        $attributes = request()->attributes;
        if (!$attributes->has('_queryspy_sampled')) {
            $rate = max(0, min(100, (float) config('queryspy.sample_rate', 100)));
            $attributes->set('_queryspy_sampled', $rate >= 100 || ($rate > 0 && random_int(1, 1000000) <= $rate * 10000));
        }

        if (!$attributes->get('_queryspy_sampled')) {
            return false;
        }

        $count = $attributes->get('_queryspy_query_count', 0);
        $limit = config('queryspy.max_queries_per_request');
        if ($limit !== null && $count >= max(0, (int) $limit)) {
            return false;
        }

        $attributes->set('_queryspy_query_count', $count + 1);
        return true;
    }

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
