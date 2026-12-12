<?php

namespace QuerySpy\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use QuerySpy\Models\QuerySpyEntry;
use QuerySpy\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class QuerySpyTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_caps_eligible_queries_per_request_and_resets_for_the_next_request()
    {
        config(['queryspy.environments' => ['testing'], 'queryspy.threshold' => 1, 'queryspy.max_queries_per_request' => 1]);
        Log::shouldReceive('channel')->twice()->with('queryspy')->andReturnSelf();
        Log::shouldReceive('info')->twice();
        Route::get('/sample-cap', function () {
            event(new QueryExecuted('select ? as value', [1], 100, DB::connection()));
            event(new QueryExecuted('select ? as value', [2], 100, DB::connection()));
            return 'OK';
        });
        $this->get('/sample-cap')->assertOk();
        $this->get('/sample-cap')->assertOk();
        $this->assertDatabaseCount('query_spy_entries', 2);
    }

    #[Test]
    public function zero_sampling_skips_the_whole_request()
    {
        config(['queryspy.environments' => ['testing'], 'queryspy.threshold' => 1, 'queryspy.sample_rate' => 0]);
        Route::get('/sample-zero', function () {
            event(new QueryExecuted('select ? as value', [1], 100, DB::connection()));
            return 'OK';
        });
        $this->get('/sample-zero')->assertOk();
        $this->assertDatabaseCount('query_spy_entries', 0);
    }

    #[Test]
    public function it_filters_routes_and_connections_before_recording()
    {
        config([
            'queryspy.environments' => ['testing'],
            'queryspy.threshold' => 1,
            'queryspy.routes.include' => ['orders/*'],
            'queryspy.routes.exclude' => ['orders/private'],
            'queryspy.connections.include' => [DB::connection()->getName()],
        ]);
        Log::shouldReceive('channel')->once()->with('queryspy')->andReturnSelf();
        Log::shouldReceive('info')->once();
        foreach (['orders/public', 'orders/private', 'other'] as $path) {
            Route::get($path, function () {
                event(new QueryExecuted('select ? as value', [1], 100, DB::connection()));
                return 'OK';
            });
        }

        $this->get('/orders/public')->assertOk();
        $this->get('/orders/private')->assertOk();
        $this->get('/other')->assertOk();
        $this->assertDatabaseCount('query_spy_entries', 1);

        config(['queryspy.connections.exclude' => [DB::connection()->getName()]]);
        $this->get('/orders/public')->assertOk();
        $this->assertDatabaseCount('query_spy_entries', 1);
    }

    #[Test]
    public function route_includes_skip_queries_without_a_matched_route()
    {
        config(['queryspy.routes.include' => ['orders/*']]);
        $this->assertFalse(\QuerySpy\Support\QuerySpy::allowsQuery(DB::connection()->getName()));
    }

    #[Test]
    public function it_assigns_the_same_request_id_within_a_request_and_a_new_one_for_the_next_request()
    {
        config(['queryspy.environments' => ['testing'], 'queryspy.threshold' => 1]);
        Log::shouldReceive('channel')->times(4)->with('queryspy')->andReturnSelf();
        Log::shouldReceive('info')->times(4);
        Route::get('/request-id-test', function () {
            event(new QueryExecuted('select ? as value', [1], 100, DB::connection()));
            event(new QueryExecuted('select ? as value', [2], 100, DB::connection()));
            return 'OK';
        });

        $this->get('/request-id-test')->assertOk();
        $this->get('/request-id-test')->assertOk();
        $ids = QuerySpyEntry::orderBy('id')->pluck('request_id');
        $this->assertNotNull($ids[0]);
        $this->assertSame($ids[0], $ids[1]);
        $this->assertSame($ids[2], $ids[3]);
        $this->assertNotSame($ids[0], $ids[2]);
    }

    #[Test]
    public function it_can_record_the_full_query_string_when_enabled()
    {
        config(['queryspy.environments' => ['testing'], 'queryspy.threshold' => 1, 'queryspy.record_query_string_values' => true, 'queryspy.record_path_values' => true]);
        Log::shouldReceive('channel')->once()->with('queryspy')->andReturnSelf();
        Log::shouldReceive('info')->once();

        Route::get('/orders/{order}', function () {
            event(new QueryExecuted('select ? as value', [123], 100, DB::connection()));
            return 'OK';
        });

        $this->get('/orders/123?token=secret')->assertOk();
        $this->assertDatabaseHas('query_spy_entries', ['route' => '/orders/123?token=secret']);
    }

    #[Test]
    public function it_stores_the_request_path_and_redacts_the_query_string()
    {
        config(['queryspy.environments' => ['testing'], 'queryspy.threshold' => 1]);
        Log::shouldReceive('channel')->once()->with('queryspy')->andReturnSelf();
        Log::shouldReceive('info')->once();

        Route::get('/orders/{order}', function () {
            event(new QueryExecuted('select ? as value', [123], 100, DB::connection()));
            return 'OK';
        });

        $this->get('/orders/123?token=secret')->assertOk();
        $this->assertDatabaseHas('query_spy_entries', ['route' => '/orders/{order}?[REDACTED]', 'type' => 'slow']);
    }

    #[Test]
    public function it_redacts_bindings_in_the_log_and_database()
    {
        config(['queryspy.environments' => ['testing'], 'queryspy.threshold' => 1]);

        Log::shouldReceive('channel')->once()->with('queryspy')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Slow query detected', \Mockery::on(
            fn ($context) => $context['bindings'] === ['[REDACTED]', '[REDACTED]']
        ));

        $connection = DB::connection();
        event(new QueryExecuted('select * from users where email = ? and id = ?', ['sara@example.com', 42], 100, $connection));

        $this->assertSame(['[REDACTED]', '[REDACTED]'], QuerySpyEntry::firstOrFail()->bindings);
    }

    #[Test]
    public function it_can_record_bindings_when_explicitly_enabled()
    {
        config(['queryspy.environments' => ['testing'], 'queryspy.threshold' => 1, 'queryspy.record_bindings' => true]);
        Log::shouldReceive('channel')->once()->with('queryspy')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Slow query detected', \Mockery::on(
            fn ($context) => $context['bindings'] === ['sara@example.com', 42]
        ));

        event(new QueryExecuted('select * from users where email = ? and id = ?', ['sara@example.com', 42], 100, DB::connection()));

        $this->assertSame(['sara@example.com', 42], QuerySpyEntry::firstOrFail()->bindings);
    }

    #[Test]
    public function it_can_store_a_slow_query_into_the_database()
    {
        QuerySpyEntry::create([
            'sql' => 'SELECT * FROM users',
            'bindings' => [],
            'time_ms' => 1234.56,
            'source_file' => 'routes/web.php',
            'source_line' => 12,
        ]);

        $this->assertDatabaseCount('query_spy_entries', 1);
    }
}
