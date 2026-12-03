<?php

namespace QuerySpy\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use QuerySpy\Support\NPlusOneDetector;
use QuerySpy\Tests\TestCase;
use QuerySpy\Tests\Fixtures\Order;

class NPlusOneDetectionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_does_not_combine_matching_queries_from_different_source_lines()
    {
        $detector = new NPlusOneDetector();
        $sql = 'select * from users where id = ?';

        $detector->collectQuery($sql, 1.0, 'app/Orders.php', 10, true);
        $detector->collectQuery($sql, 1.0, 'app/Orders.php', 10, true);
        $detector->collectQuery($sql, 1.0, 'app/Orders.php', 20, true);

        $detector->storeDetectedNPlusOneQueries(3);

        $this->assertDatabaseMissing('query_spy_entries', ['type' => 'n_plus_one']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Capture in the testing environment for these tests.
        config(['queryspy.environments' => []]);
    }

    #[Test]
    public function it_records_an_n_plus_one_when_an_http_request_terminates()
    {
        config(['queryspy.n_plus_one.threshold' => 3]);
        DB::statement('create table orders (id integer, user_id integer)');
        DB::statement('create table users (id integer, name varchar(255))');
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Sara'],
            ['id' => 2, 'name' => 'Ali'],
            ['id' => 3, 'name' => 'Mina'],
        ]);
        DB::table('orders')->insert([
            ['id' => 1, 'user_id' => 1],
            ['id' => 2, 'user_id' => 2],
            ['id' => 3, 'user_id' => 3],
        ]);

        Route::get('/test-orders/{id}', function () {
            foreach (Order::all() as $order) {
                $order->user;
            }

            return 'OK';
        });

        $response = $this->get('/test-orders/123');
        $response->assertOk();
        $this->assertDatabaseHas('query_spy_entries', [
            'type' => 'n_plus_one',
            'occurrences' => 3,
            'route' => '/test-orders/{id}',
        ]);
    }

    #[Test]
    public function it_detects_repeated_customer_queries_while_showing_orders()
    {
        DB::statement('create table orders (id integer, user_id integer)');
        DB::statement('create table users (id integer, name varchar(255))');
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Sara'],
            ['id' => 2, 'name' => 'Ali'],
            ['id' => 3, 'name' => 'Mina'],
        ]);
        DB::table('orders')->insert([
            ['id' => 1, 'user_id' => 1],
            ['id' => 2, 'user_id' => 2],
            ['id' => 3, 'user_id' => 3],
        ]);

        $orders = Order::all();

        foreach ($orders as $order) {
            $order->user;
        }


        app(NPlusOneDetector::class)->storeDetectedNPlusOneQueries(3);

        $this->assertDatabaseHas('query_spy_entries', [
            'type' => 'n_plus_one',
            'occurrences' => 3,
        ]);
    }

    #[Test]
    public function it_does_not_flag_repeated_queries_that_are_not_relations()
    {
        config(['queryspy.n_plus_one.threshold' => 3]);

        // A repeated query that does not come from an Eloquent relationship.
        for ($i = 1; $i <= 3; $i++) {
            DB::select('select ? as val', [$i]);
        }

        // Simulate the end of the request.
        app(NPlusOneDetector::class)->storeDetectedNPlusOneQueries(3);

        $this->assertDatabaseMissing('query_spy_entries', [
            'type'        => 'n_plus_one',
        ]);
    }

    #[Test]
    public function it_ignores_query_shapes_below_the_threshold()
    {
        config(['queryspy.n_plus_one.threshold' => 5]);

        for ($i = 1; $i <= 2; $i++) {
            DB::select('select ? as val', [$i]);
        }

        app(NPlusOneDetector::class)->storeDetectedNPlusOneQueries(5);

        $this->assertDatabaseMissing('query_spy_entries', ['type' => 'n_plus_one']);
    }
}
