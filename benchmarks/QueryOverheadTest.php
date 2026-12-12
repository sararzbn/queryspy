<?php

namespace QuerySpy\Benchmarks;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use QuerySpy\Tests\TestCase;

/** Manual benchmark, not part of the automated test suite. */
class QueryOverheadTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function measure_query_recording_overhead(): void
    {
        config(['queryspy.environments' => ['testing'], 'queryspy.n_plus_one.enabled' => false]);
        $iterations = 200;
        $rounds = 5;
        $results = ['disabled' => [], 'enabled' => [], 'recording' => []];

        // Warm up the database connection and framework before measuring.
        DB::select('select 1');

        for ($round = 0; $round < $rounds; $round++) {
            // Rotate the order to reduce bias from always running a case first.
            $cases = array_keys($results);
            $cases = array_merge(array_slice($cases, $round % 3), array_slice($cases, 0, $round % 3));
            foreach ($cases as $case) {
                config([
                    'queryspy.enabled' => $case !== 'disabled',
                    'queryspy.threshold' => $case === 'recording' ? -1 : PHP_INT_MAX,
                ]);
                $start = hrtime(true);
                for ($i = 0; $i < $iterations; $i++) {
                    DB::select('select 1');
                }
                $results[$case][] = (hrtime(true) - $start) / 1e6;
            }
        }

        fwrite(STDOUT, "\nMilliseconds per {$iterations} queries (median of {$rounds} rounds):\n");
        foreach ($results as $case => $times) {
            sort($times);
            fwrite(STDOUT, sprintf("  %-10s %.2f ms\n", $case, $times[intdiv($rounds, 2)]));
        }
        $this->assertCount($rounds, $results['recording']);
    }
}
