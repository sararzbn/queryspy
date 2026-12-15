<?php

namespace QuerySpy\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use QuerySpy\Models\QuerySpyEntry;
use QuerySpy\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class DashboardRouteTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function route_summary_counts_recorded_slow_executions_and_respects_filters()
    {
        $base = ['bindings' => [], 'type' => 'slow', 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111'];
        QuerySpyEntry::create($base + ['sql' => 'select orders', 'route' => '/orders', 'time_ms' => 400]);
        QuerySpyEntry::create($base + ['sql' => 'select orders', 'route' => '/orders', 'time_ms' => 600]);
        QuerySpyEntry::create($base + ['sql' => 'select users', 'route' => '/users', 'time_ms' => 1500]);
        QuerySpyEntry::create($base + ['sql' => 'select cli', 'route' => null, 'time_ms' => 9000]);
        QuerySpyEntry::create(['sql' => 'select nplus', 'bindings' => [], 'type' => 'n_plus_one', 'route' => '/orders', 'time_ms' => 9999, 'occurrences' => 8]);

        $summary = $this->get('/queryspy')->assertOk()->viewData('routeSummary');
        $this->assertSame(['/users', '/orders'], $summary->pluck('route')->all());
        $this->assertEquals(2, $summary[1]->slow_count);
        $this->assertEquals(1000, $summary[1]->total_time_ms);

        $filtered = $this->get('/queryspy?min_time=500')->assertOk()->viewData('routeSummary');
        $this->assertEquals(1, $filtered[1]->slow_count);
        $this->assertEquals(600, $filtered[1]->total_time_ms);
        $this->assertCount(0, $this->get('/queryspy?type=n_plus_one')->assertOk()->viewData('routeSummary'));
    }

    #[Test]
    public function it_groups_queries_with_different_literal_values_and_shows_each_execution()
    {
        $base = ['bindings' => [], 'type' => 'slow', 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111', 'source_file' => 'app/Orders.php', 'source_line' => 10];
        $first = QuerySpyEntry::create($base + ['sql' => "select * from orders where id = 1 and status = 'new'", 'time_ms' => 400]);
        QuerySpyEntry::create($base + ['sql' => "select * from orders where id = 2 and status = 'paid'", 'time_ms' => 600]);

        $response = $this->get('/queryspy')->assertOk()->assertSee('Total: 1000 ms');
        $this->assertCount(1, $response->viewData('entries'));
        $this->get('/queryspy/entries/' . $first->id)->assertOk()->assertSee('id = 1')->assertSee('id = 2');
        $this->get('/queryspy/entries/' . $first->id . '?search=paid')->assertOk()->assertSee('id = 2')->assertDontSee('id = 1');
    }

    #[Test]
    public function unsupported_sql_and_legacy_entries_are_not_incorrectly_grouped()
    {
        $base = ['bindings' => [], 'type' => 'slow', 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111', 'time_ms' => 400];
        QuerySpyEntry::create($base + ['sql' => 'select "field1" from users']);
        QuerySpyEntry::create($base + ['sql' => 'select "field2" from users']);
        $legacy = QuerySpyEntry::create($base + ['sql' => 'select id from users where id = 1']);
        $legacy->sql_fingerprint = null;
        $legacy->save();
        $this->assertCount(3, $this->get('/queryspy')->assertOk()->viewData('entries'));
    }

    #[Test]
    public function fingerprint_preserves_identifiers_and_handles_escaped_quotes()
    {
        $fingerprint = \QuerySpy\Support\SqlFingerprint::class;
        $this->assertSame(
            $fingerprint::make("select `field1` from t where name = 'O''Brien' and amount = 1.5"),
            $fingerprint::make("select `field1` from t where name = 'Sara' and amount = 2.5")
        );
        $this->assertNotSame(
            $fingerprint::make('select `field1` from t where id = 1'),
            $fingerprint::make('select `field2` from t where id = 1')
        );
        $this->assertNotSame(
            $fingerprint::make("select 'unclosed 1"),
            $fingerprint::make("select 'unclosed 2")
        );
    }

    #[Test]
    public function it_shows_only_matching_individual_executions_and_keeps_filters()
    {
        $base = ['sql' => 'select * from orders where id = ?', 'bindings' => [], 'type' => 'slow', 'route' => '/orders', 'source_file' => 'app/Orders.php', 'source_line' => 10];
        $first = QuerySpyEntry::create($base + ['time_ms' => 400, 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111']);
        QuerySpyEntry::create($base + ['time_ms' => 600, 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111']);
        QuerySpyEntry::create($base + ['time_ms' => 900, 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c222']);
        QuerySpyEntry::create(array_merge($base, ['time_ms' => 800, 'source_line' => 20, 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111']));

        $this->get('/queryspy')->assertOk()->assertSee('View executions')->assertSee('/queryspy/entries/' . $first->id);
        $this->get('/queryspy/entries/' . $first->id)->assertOk()->assertSee('400 ms')->assertSee('600 ms')->assertDontSee('900 ms')->assertDontSee('800 ms');
        $this->get('/queryspy/entries/' . $first->id . '?min_time=500')->assertOk()->assertDontSee('400 ms')->assertSee('600 ms');
    }

    #[Test]
    public function execution_details_require_the_same_authorization_as_the_dashboard()
    {
        $entry = QuerySpyEntry::create(['sql' => 'select 1', 'bindings' => [], 'time_ms' => 100, 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111']);
        $this->app['env'] = 'production';
        $this->get('/queryspy/entries/' . $entry->id)->assertForbidden();
    }

    #[Test]
    public function it_sorts_by_highest_displayed_time_and_keeps_sorting_across_pages()
    {
        for ($i = 1; $i <= 21; $i++) {
            QuerySpyEntry::create(['sql' => "select sort_test_{$i}", 'bindings' => [], 'time_ms' => $i * 100]);
        }

        $firstPage = $this->get('/queryspy?search=sort_test&sort=slowest');
        $firstPage->assertOk()->assertSee('value="slowest" selected', false)
            ->assertSee('sort=slowest', false)->assertSee('search=sort_test', false);
        $this->assertSame('select sort_test_21', $firstPage->viewData('entries')->first()['sql']);
        $secondPage = $this->get('/queryspy?search=sort_test&sort=slowest&page=2')->assertOk();
        $this->assertSame('select sort_test_1', $secondPage->viewData('entries')->first()['sql']);
    }

    #[Test]
    public function it_defaults_to_newest_for_unknown_sort_values()
    {
        $older = QuerySpyEntry::create(['sql' => 'select older', 'bindings' => [], 'time_ms' => 999]);
        $older->created_at = '2026-01-01 10:00:00';
        $older->save();
        $newer = QuerySpyEntry::create(['sql' => 'select newer', 'bindings' => [], 'time_ms' => 100]);
        $newer->created_at = '2026-01-02 10:00:00';
        $newer->save();

        foreach (['/queryspy', '/queryspy?sort=unexpected'] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertSame('select newer', $response->viewData('entries')->first()['sql']);
        }
    }

    #[Test]
    public function it_sorts_groups_by_their_slowest_execution_not_their_combined_time()
    {
        $base = ['sql' => 'select grouped', 'bindings' => [], 'type' => 'slow', 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111'];
        QuerySpyEntry::create($base + ['time_ms' => 400]);
        QuerySpyEntry::create($base + ['time_ms' => 400]);
        QuerySpyEntry::create(['sql' => 'select individual', 'bindings' => [], 'time_ms' => 500, 'type' => 'slow']);
        QuerySpyEntry::create(['sql' => 'select n_plus_one', 'bindings' => [], 'time_ms' => 600, 'type' => 'n_plus_one', 'occurrences' => 10]);

        $entries = $this->get('/queryspy?sort=slowest')->assertOk()->viewData('entries');
        $this->assertSame(['select n_plus_one', 'select individual', 'select grouped'], $entries->getCollection()->pluck('sql')->all());
    }

    #[Test]
    public function it_filters_dates_inclusively_and_supports_open_ended_ranges()
    {
        foreach (['2026-04-09 23:59:59', '2026-04-10 00:00:00', '2026-04-11 23:59:59', '2026-04-12 00:00:00'] as $index => $date) {
            $entry = QuerySpyEntry::create(['sql' => "select date_test_{$index}", 'bindings' => [], 'time_ms' => 100]);
            $entry->created_at = $date;
            $entry->save();
        }

        $this->get('/queryspy?date_from=2026-04-10&date_to=2026-04-11')
            ->assertOk()->assertDontSee('date_test_0')->assertSee('date_test_1')->assertSee('date_test_2')->assertDontSee('date_test_3')
            ->assertSee('value="2026-04-10"', false)->assertSee('value="2026-04-11"', false);

        $this->get('/queryspy?date_to=2026-04-10')->assertOk()->assertSee('date_test_0')->assertSee('date_test_1')->assertDontSee('date_test_2');
        $this->get('/queryspy?date_from=2026-04-11')->assertOk()->assertDontSee('date_test_1')->assertSee('date_test_2')->assertSee('date_test_3');
    }

    #[Test]
    public function it_rejects_invalid_or_reversed_date_ranges()
    {
        $this->get('/queryspy?date_from=2026-02-30')->assertSessionHasErrors('date_from');
        $this->get('/queryspy?date_from=2026-04-11&date_to=2026-04-10')->assertSessionHasErrors('date_to');
    }

    #[Test]
    public function it_groups_only_matching_slow_queries_in_the_same_request()
    {
        $base = ['sql' => 'select * from orders where id = ?', 'bindings' => [], 'type' => 'slow', 'route' => '/orders', 'source_file' => 'app/Orders.php', 'source_line' => 10];
        QuerySpyEntry::create($base + ['time_ms' => 400, 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111']);
        QuerySpyEntry::create($base + ['time_ms' => 600, 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c111']);
        QuerySpyEntry::create($base + ['time_ms' => 700, 'request_id' => '6f8e71bc-d249-4a37-9773-f1d76ff4c222']);
        QuerySpyEntry::create($base + ['time_ms' => 800]);
        QuerySpyEntry::create($base + ['time_ms' => 900]);

        $response = $this->get('/queryspy')->assertOk()->assertSee('Repetitions')->assertSee('Slowest: 600 ms')->assertSee('Total: 1000 ms')->assertDontSee('@if');
        $this->assertCount(4, $response->viewData('entries'));
    }

    #[Test]
    public function it_filters_entries_by_type()
    {
        QuerySpyEntry::create(['sql' => 'select slow_example', 'bindings' => [], 'time_ms' => 100, 'type' => 'slow']);
        QuerySpyEntry::create(['sql' => 'select n_plus_one_example', 'bindings' => [], 'time_ms' => 100, 'type' => 'n_plus_one']);

        $this->get('/queryspy?type=n_plus_one')
            ->assertOk()
            ->assertSee('n_plus_one_example')
            ->assertDontSee('slow_example')
            ->assertSee('value="n_plus_one" selected', false);

        $this->get('/queryspy?type=slow')
            ->assertOk()
            ->assertSee('slow_example')
            ->assertDontSee('n_plus_one_example');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
    }

    #[Test]
    public function it_paginates_results_and_preserves_filters()
    {
        for ($i = 1; $i <= 21; $i++) {
            QuerySpyEntry::create([
                'sql' => "select matching_query_{$i}",
                'bindings' => [],
                'time_ms' => 100,
            ]);
        }

        $firstPage = $this->get('/queryspy?search=matching_query&date_from=2020-01-01');
        $firstPage->assertOk()->assertSee('page=2', false)->assertSee('search=matching_query', false)->assertSee('date_from=2020-01-01', false);
        $this->assertCount(20, $firstPage->viewData('entries'));

        $secondPage = $this->get('/queryspy?search=matching_query&page=2');
        $secondPage->assertOk();
        $this->assertCount(1, $secondPage->viewData('entries'));
    }

    #[Test]
    public function dashboard_requires_explicit_access_outside_local()
    {
        $this->app['env'] = 'production';
        $this->get('/queryspy')->assertForbidden();

        \Illuminate\Support\Facades\Gate::define('viewQuerySpy', fn ($user = null) => true);
        $this->get('/queryspy')->assertOk();
    }

    #[Test]
    public function it_shows_a_possible_n_plus_one_and_its_occurrences()
    {
        QuerySpyEntry::create([
            'sql' => 'select * from users where id = ?',
            'bindings' => [],
            'time_ms' => 45,
            'type' => 'n_plus_one',
            'occurrences' => 15,
        ]);

        $this->get('/queryspy')
            ->assertOk()
            ->assertSee('Possible N+1')
            ->assertSee('15');
    }

    #[Test]
    public function it_loads_the_queryspy_dashboard_page()
    {
        $entry = QuerySpyEntry::create([
            'sql' => 'SELECT * FROM users ORDER BY name',
            'bindings' => [],
            'time_ms' => 1234.56,
            'source_file' => 'routes/web.php',
            'source_line' => 12,
            'route' => '/orders/123',
        ]);

        $entry->created_at = '2026-01-15 10:30:00';
        $entry->save();

        $response = $this->get('/queryspy');

        $response->assertStatus(200);
        $response->assertSee('Query activity');
        $response->assertSee('SELECT * FROM users');
        $response->assertSee('ORDER BY');
        $response->assertSee('Copy SQL');
        $response->assertSee('2026-01-15 10:30:00');
        $response->assertSee('/orders/123');
    }
}
