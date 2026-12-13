<?php

namespace QuerySpy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use QuerySpy\Console\AnalyzeCommand;
use QuerySpy\Console\ClearCommand;
use QuerySpy\Console\ExportCommand;
use QuerySpy\Console\PruneCommand;
use QuerySpy\Models\QuerySpyEntry;
use QuerySpy\Support\QuerySpy;
use QuerySpy\Support\NPlusOneDetector;
use QuerySpy\Support\RequestRoute;
use QuerySpy\Support\RequestId;
use Illuminate\Support\Facades\Schema;

class QuerySpyServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/queryspy.php' => config_path('queryspy.php'),
        ], 'queryspy-config');

        DB::listen(function ($query) {

            // Respect the master switch and the allowed environments.
            if (!QuerySpy::isEnabled() || !QuerySpy::allowsQuery($query->connectionName)) {
                return;
            }

            // Never profile QuerySpy's own reads/writes, so we don't count
            // (or recurse into) the queries this listener itself triggers.
            if (str_contains($query->sql, 'query_spy_entries')) {
                return;
            }

            if (!QuerySpy::shouldCaptureRequestQuery()) {
                return;
            }

            $source = $this->resolveSource();
            $route = RequestRoute::current();
            $requestId = RequestId::current();

            // Feed every query to the N+1 detector. It tallies query shapes
            // now and decides which ones repeated too often when the request
            // ends (see the terminating callback below).
            if (config('queryspy.n_plus_one.enabled', true)) {
                app(NPlusOneDetector::class)->collectQuery(
                    $query->sql,
                    $query->time,
                    $source['file'] ?? null,
                    $source['line'] ?? null,
                    $source['is_relation_query'] ?? false,
                    $route,
                    $requestId
                );
            }

            // Record individual slow queries above the time threshold.
            $threshold = config('queryspy.threshold', 300);

            if ($query->time > $threshold) {
                // Guard: table may not be migrated yet. This check runs a
                // fast query, which is why it stays inside the slow branch —
                // it can never re-enter this branch and recurse.
                if (!Schema::hasTable('query_spy_entries') || !Schema::hasColumn('query_spy_entries', 'route') || !Schema::hasColumn('query_spy_entries', 'request_id') || !Schema::hasColumn('query_spy_entries', 'sql_fingerprint')) {
                    return;
                }

                $bindings = config('queryspy.record_bindings', false)
                    ? $query->connection->prepareBindings($query->bindings)
                    : array_fill(0, count($query->bindings), '[REDACTED]');

                Log::channel('queryspy')->info('Slow query detected', [
                    'sql' => $query->sql,
                    'bindings' => $bindings,
                    'time_ms' => $query->time,
                    'source' => $source,
                ]);

                QuerySpyEntry::create([
                    'sql' => $query->sql,
                    'bindings' => $bindings,
                    'time_ms' => $query->time,
                    'type' => 'slow',
                    'route' => $route,
                    'request_id' => $requestId,
                    'source_file' => $source['file'] ?? null,
                    'source_line' => $source['line'] ?? null,
                ]);
            }
        });

        // When the request (or command) finishes, persist any query shapes
        // that repeated often enough to look like an N+1 problem.
        $this->app->terminating(function () {
            if (!QuerySpy::isEnabled() || !config('queryspy.n_plus_one.enabled', true)) {
                return;
            }

            app(NPlusOneDetector::class)->storeDetectedNPlusOneQueries(
                (int) config('queryspy.n_plus_one.threshold', 5)
            );
        });


        if ($this->app->runningInConsole()) {
            $this->commands([
                AnalyzeCommand::class,
                ExportCommand::class,
                ClearCommand::class,
                PruneCommand::class,
            ]);
        }

        if (!$this->app->routesAreCached()) {
            Route::middleware('web')
                ->prefix('queryspy')
                ->group(__DIR__ . '/../routes/web.php');
        }

        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'queryspy');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

    }

    /**
     * Find the first application frame (routes/app/resources) that issued
     * the query, as a path relative to the project root, plus its line.
     *
     * @return array{file: string, line: int|null}|null
     */
    protected function resolveSource(): ?array
    {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

        $isRelationQuery = false;

        foreach ($backtrace as $frame) {
            if (($frame['function'] ?? null) === 'getRelationshipFromMethod') {
                $isRelationQuery = true;
                break;
            }
        }

        $frame = collect($backtrace)->first(function ($trace) {
            if (!isset($trace['file'])) {
                return false;
            }

            $file = $trace['file'];

            return str_starts_with($file, base_path('routes')) ||
                str_starts_with($file, base_path('app')) ||
                str_starts_with($file, base_path('resources'));
        });

        if (!$frame) {
            return ['is_relation_query' => $isRelationQuery];
        }

        return [
            'file' => str_replace(base_path() . '/', '', $frame['file']),
            'line' => $frame['line'] ?? null,
            'is_relation_query' => $isRelationQuery,
        ];
    }

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/queryspy.php', 'queryspy'
        );

        // Shared across the request so the listener and the terminating
        // callback operate on the same tally of queries.
        $this->app->singleton(NPlusOneDetector::class);
    }
}
