<?php

namespace QuerySpy\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use QuerySpy\Models\QuerySpyEntry;

class QuerySpySeeder extends Seeder
{
    /**
     * Seed the query_spy_entries table with fake "slow query" rows so the
     * QuerySpy dashboard / export / analyze commands have data to work with
     * during local development.
     */
    public function run(): void
    {
        $queries = [
            "SELECT * FROM users ORDER BY created_at DESC",
            "SELECT * FROM orders JOIN users ON users.id = orders.user_id JOIN products ON products.id = orders.product_id",
            "SELECT * FROM posts WHERE title LIKE '%laravel%' ORDER BY views DESC",
            "SELECT COUNT(*) FROM logs WHERE created_at BETWEEN '2025-01-01' AND '2025-12-31'",
            "SELECT * FROM invoices JOIN customers ON customers.id = invoices.customer_id WHERE invoices.paid = 0",
            "UPDATE products SET stock = stock - 1 WHERE id IN (SELECT product_id FROM order_items)",
            "SELECT * FROM comments JOIN posts ON posts.id = comments.post_id JOIN users ON users.id = comments.user_id ORDER BY comments.created_at",
        ];

        $sources = [
            ['file' => 'routes/web.php', 'line' => 12, 'route' => '/dashboard'],
            ['file' => 'app/Http/Controllers/OrderController.php', 'line' => 45, 'route' => '/orders/123'],
            ['file' => 'app/Http/Controllers/ReportController.php', 'line' => 88, 'route' => '/reports'],
            ['file' => 'app/Services/InvoiceService.php', 'line' => 130, 'route' => '/invoices/42'],
        ];

        $count = 40;

        for ($i = 0; $i < $count; $i++) {
            $source = $sources[array_rand($sources)];

            QuerySpyEntry::create([
                'sql'         => $queries[array_rand($queries)],
                'bindings'    => [],
                // Random slow time between 300ms and 5000ms (above the 300ms threshold).
                'time_ms'     => round(mt_rand(300, 5000) + mt_rand(0, 99) / 100, 2),
                'source_file' => $source['file'],
                'source_line' => $source['line'],
                'route'       => $source['route'],
            ]);
        }

        QuerySpyEntry::create([
            'sql' => 'select * from users where id = ?',
            'bindings' => [],
            'time_ms' => 45.0,
            'type' => 'n_plus_one',
            'occurrences' => 15,
            'source_file' => 'app/Http/Controllers/OrderController.php',
            'source_line' => 45,
            'route' => '/orders/123',
        ]);

        $requestId = (string) Str::uuid();
        for ($i = 0; $i < 10; $i++) {
            QuerySpyEntry::create([
                'sql' => 'select * from orders where id = ?',
                'bindings' => ['[REDACTED]'],
                'time_ms' => 350 + $i * 10,
                'type' => 'slow',
                'source_file' => 'app/Http/Controllers/OrderController.php',
                'source_line' => 45,
                'route' => '/orders',
                'request_id' => $requestId,
            ]);
        }

        $this->command?->info("Seeded {$count} slow queries, one N+1, and 10 repeated slow queries.");
    }
}
