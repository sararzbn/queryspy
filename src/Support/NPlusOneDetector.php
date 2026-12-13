<?php

namespace QuerySpy\Support;

use Illuminate\Support\Facades\Schema;
use QuerySpy\Models\QuerySpyEntry;

/**
 * Collects the queries run during a single request and, when flushed,
 * records any query shape that repeated often enough to look like an
 * N+1 problem.
 *
 * Registered as a singleton, so the same instance accumulates queries
 * across the whole request and is flushed once when the request ends.
 */
class NPlusOneDetector
{
    /**
     * Queries seen this request, keyed by SQL shape.
     *
     * @var array<string, array{sql: string, count: int, total_time: float, source_file: ?string, source_line: ?int}>
     */
    protected array $queries = [];

    /**
     * True while storing, so the INSERTs we make don't get recorded.
     */
    protected bool $storing = false;

    /**
     * Record a single executed query.
     */
    public function collectQuery(string $sql, float $timeMs, ?string $sourceFile = null, ?int $sourceLine = null, bool $isRelationQuery = false, ?string $route = null, ?string $requestId = null): void
    {
        if ($this->storing) {
            return;
        }

        if (!$isRelationQuery) {
            return;
        }

        $key = json_encode([$sql, $sourceFile, $sourceLine, $route, $requestId], JSON_THROW_ON_ERROR);

        if (!isset($this->queries[$key])) {
            $this->queries[$key] = [
                'sql'         => $sql,
                'count'       => 0,
                'total_time'  => 0.0,
                'source_file' => $sourceFile,
                'source_line' => $sourceLine,
                'route'       => $route,
                'request_id'  => $requestId,
            ];
        }

        $this->queries[$key]['count']++;
        $this->queries[$key]['total_time'] += $timeMs;
    }

    /**
     * Persist any query shape repeated at least $threshold times as an
     * n_plus_one entry, then reset for the next request.
     */
    public function storeDetectedNPlusOneQueries(int $threshold): void
    {
        if (empty($this->queries) || !Schema::hasTable('query_spy_entries') || !Schema::hasColumn('query_spy_entries', 'route') || !Schema::hasColumn('query_spy_entries', 'request_id') || !Schema::hasColumn('query_spy_entries', 'sql_fingerprint')) {
            $this->queries = [];

            return;
        }

        $this->storing = true;

        try {
            foreach ($this->queries as $entry) {

                if ($entry['count'] < $threshold) {
                    continue;
                }

                QuerySpyEntry::create([
                    'sql'         => $entry['sql'],
                    'bindings'    => [],
                    'time_ms'     => round($entry['total_time'], 2),
                    'type'        => 'n_plus_one',
                    'occurrences' => $entry['count'],
                    'source_file' => $entry['source_file'],
                    'source_line' => $entry['source_line'],
                    'route'       => $entry['route'],
                    'request_id'  => $entry['request_id'],
                ]);
            }
        } finally {
            $this->queries = [];
            $this->storing = false;
        }
    }

    /**
     * Expose the current tally (useful for tests / debugging).
     *
     * @return array<string, array{sql: string, count: int, total_time: float, source_file: ?string, source_line: ?int}>
     */
    public function all(): array
    {
        return $this->queries;
    }
}
