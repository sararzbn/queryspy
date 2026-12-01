<?php

namespace QuerySpy\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use QuerySpy\Models\QuerySpyEntry;
use QuerySpy\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class DashboardRouteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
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
            ->assertSee('15 occurrences');
    }

    #[Test]
    public function it_loads_the_queryspy_dashboard_page()
    {

        QuerySpyEntry::create([
            'sql' => 'SELECT * FROM users ORDER BY name',
            'bindings' => [],
            'time_ms' => 1234.56,
            'source_file' => 'routes/web.php',
            'source_line' => 12,
        ]);

        $response = $this->get('/queryspy');

        $response->assertStatus(200);
        $response->assertSee('QuerySpy – Slow Queries');
        $response->assertSee('SELECT * FROM users');
        $response->assertSee('ORDER BY');
    }
}
