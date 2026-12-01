<?php

namespace QuerySpy\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use QuerySpy\Models\QuerySpyEntry;
use QuerySpy\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QuerySpyTest extends TestCase
{
    use RefreshDatabase;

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
