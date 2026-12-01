<?php

namespace QuerySpy\Support;

use Illuminate\Support\Facades\Route;

class RequestRoute
{
    public static function current(): ?string
    {
        if (!Route::current()) {
            return null;
        }

        $request = request();
        $path = $request->getPathInfo();
        $query = $request->server('QUERY_STRING');

        if ($query === null || $query === '') {
            return $path;
        }

        if (config('queryspy.record_query_string_values', false)) {
            return $path . '?' . $query;
        }

        // Hide the entire query string: even parameter names may contain secrets.
        return $path . '?[REDACTED]';
    }
}
