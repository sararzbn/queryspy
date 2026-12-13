<?php

return [
    /*
     * Master switch. Set QUERYSPY_ENABLED=false in your .env to disable
     * query capturing entirely, regardless of environment.
     */
    'enabled' => env('QUERYSPY_ENABLED', true),

    /*
     * Only capture queries in these environments. An empty array means
     * "capture in all environments". Keeping this restricted to local/
     * staging prevents QuerySpy from writing to your production database.
     */
    'environments' => ['local', 'staging'],

    // Empty include lists allow all; exclusions take precedence. Route patterns
    // match Laravel route URIs (without a leading slash), with * as a wildcard.
    'routes' => ['include' => [], 'exclude' => []],
    'connections' => ['include' => [], 'exclude' => []],

    // HTTP request sampling (0–100 percent) and optional per-request query cap.
    // Commands and jobs without a matched HTTP route are not affected.
    'sample_rate' => env('QUERYSPY_SAMPLE_RATE', 100),
    'max_queries_per_request' => env('QUERYSPY_MAX_QUERIES_PER_REQUEST', null),

    /*
     * Queries slower than this many milliseconds are recorded.
     */
    'threshold' => env('QUERYSPY_THRESHOLD', 300),

    /*
     * How many days to keep recorded queries. The queryspy:prune command
     * deletes entries older than this. Schedule it to keep the table tidy.
     */
    'retention_days' => env('QUERYSPY_RETENTION_DAYS', 7),

    // Record route patterns instead of potentially sensitive path values by default.
    'record_path_values' => env('QUERYSPY_RECORD_PATH_VALUES', false),

    // Bindings may contain passwords or personal data. Opt in only when needed.
    'record_bindings' => env('QUERYSPY_RECORD_BINDINGS', false),

    // Query string values are hidden unless explicitly enabled.
    'record_query_string_values' => env('QUERYSPY_RECORD_QUERY_STRING_VALUES', false),

    // Hide selected suggestion rules for SQL matching these wildcard patterns.
    'suggestions' => ['ignore' => []],

    /*
     * N+1 query detection. QuerySpy watches the queries within a single
     * request and, when the same query shape runs many times, records it
     * as a likely N+1 problem (even if each individual query is fast).
     */
    'n_plus_one' => [
        // Set QUERYSPY_N_PLUS_ONE=false to turn detection off.
        'enabled' => env('QUERYSPY_N_PLUS_ONE', true),

        // A query shape repeated at least this many times in one request
        // is flagged as an N+1. Raise it to reduce noise.
        'threshold' => env('QUERYSPY_N_PLUS_ONE_THRESHOLD', 5),
    ],
];
