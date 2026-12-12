# 🕵️ QuerySpy – Laravel Slow Query Profiler

[![tests](https://github.com/sararzbn/queryspy/actions/workflows/tests.yml/badge.svg)](https://github.com/sararzbn/queryspy/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/sararzbn/queryspy.svg)](https://packagist.org/packages/sararzbn/queryspy)
[![License](https://img.shields.io/packagist/l/sararzbn/queryspy.svg)](https://packagist.org/packages/sararzbn/queryspy)

**QuerySpy** is a developer-friendly profiler for Laravel that captures slow SQL queries and suggests optimizations.

![QuerySpy dashboard showing slow queries and filters](docs/dashboard.png)

Supports Laravel 11, 12, and 13. Laravel 13 requires PHP 8.3 or later.

## 🚀 Features

- Logs all slow database queries
- Detects possible N+1 queries caused by repeated Eloquent relationship loading
- Dark dashboard with search, filters, and pagination
- Records request paths for slow queries and possible N+1 issues
- Groups identical slow queries from the same request and source, showing their count and total time
- Smart suggestions (e.g. avoid SELECT *, use WHERE, add LIMIT)
- CLI commands to export or clear query logs
- Works out of the box with zero config
- Automated test suite

## 📦 Installation

To install the package, simply run the following Composer command:

```
composer require sararzbn/queryspy
```

## ⚙️ Configuration

Publish the config file to customize QuerySpy:

```
php artisan vendor:publish --tag=queryspy-config
```

This creates `config/queryspy.php` with the following options:

| Option | Default | Description |
|---|---|---|
| `enabled` | `true` | Master switch. Set `QUERYSPY_ENABLED=false` in `.env` to disable capturing entirely. |
| `environments` | `['local', 'staging']` | Only capture queries in these environments. An empty array `[]` means capture everywhere. |
| `threshold` | `300` | Queries slower than this many milliseconds are recorded. Override with `QUERYSPY_THRESHOLD`. |
| `routes` | `include: [], exclude: []` | Select route URI patterns to capture or ignore. |
| `connections` | `include: [], exclude: []` | Select database connection names to capture or ignore. |
| `sample_rate` | `100` | Percentage of matched HTTP requests to inspect (`QUERYSPY_SAMPLE_RATE`). |
| `max_queries_per_request` | `null` | Maximum eligible queries inspected per matched HTTP request (`QUERYSPY_MAX_QUERIES_PER_REQUEST`); `null` means unlimited. |
| `record_path_values` | `false` | Record actual request paths instead of route patterns when enabled via `QUERYSPY_RECORD_PATH_VALUES`. |
| `record_bindings` | `false` | Record query binding values in the database and log when enabled via `QUERYSPY_RECORD_BINDINGS`. These values can include sensitive data. |
| `record_query_string_values` | `false` | Record the full query string when enabled via `QUERYSPY_RECORD_QUERY_STRING_VALUES`. |
| `n_plus_one.enabled` | `true` | Enable detection of possible N+1 queries. Override with `QUERYSPY_N_PLUS_ONE`. |
| `n_plus_one.threshold` | `5` | Flag an Eloquent relationship query repeated at least this many times in one request. Override with `QUERYSPY_N_PLUS_ONE_THRESHOLD`. |

You can also configure these via `.env`:

```
QUERYSPY_ENABLED=true
QUERYSPY_THRESHOLD=300
QUERYSPY_RECORD_QUERY_STRING_VALUES=false
QUERYSPY_N_PLUS_ONE=true
QUERYSPY_N_PLUS_ONE_THRESHOLD=5
```

To limit which queries are monitored, edit `config/queryspy.php`:

```php
'routes' => ['include' => ['orders/*'], 'exclude' => ['orders/private']],
'connections' => ['include' => ['mysql'], 'exclude' => []],
```

An empty `include` list allows all routes or connections. Exclusions take
precedence. Route patterns match Laravel route URIs, such as `orders/{order}`;
`*` matches any characters. When route includes are set, queries outside a
matched route (including commands and jobs) are skipped. These filters apply to
both slow queries and N+1 detection.

For high-traffic applications, set `QUERYSPY_SAMPLE_RATE=10` to inspect about
10% of matched HTTP requests. Set `QUERYSPY_MAX_QUERIES_PER_REQUEST=100` to
inspect at most the first 100 eligible queries in each selected request. The
same sampling decision applies to all queries in a request. Queries past the
limit are not inspected, so slow queries and N+1 issues can be missed or have
incomplete totals. Commands, jobs and queries outside matched routes are not
sampled or capped by these settings. Existing records are not affected.

> **⚠️ Upgrade note (v1.2):** QuerySpy now only captures queries in the
> environments listed in `environments` (default `local` and `staging`), so it
> no longer writes to your **production** database out of the box. If you relied
> on capturing in another environment, add it to the list or set `environments`
> to `[]`.

## 🗄️ Database Migration

QuerySpy stores slow queries in a dedicated database table. To create it, run:


```
php artisan migrate
```

## 🖥️ Usage

### Dashboard

Append `/queryspy` to your application's base URL to open the dashboard. For
example, if your application runs at `https://my-app.test`, visit:

```
https://my-app.test/queryspy
```

Search by SQL or source, filter by minimum execution time, query type, or date range, and
browse results 20 at a time. The dashboard also shows when each entry was recorded.
Both dates are inclusive, and you may enter just a start or end date.
Sort by newest first or highest displayed time; the latter compares the slowest
individual execution for slow queries with the total time for N+1 summaries.
Choose **View executions** on a repeated slow-query group to see each recorded
execution and its duration; the active minimum-time and date filters still apply.
It shows the route pattern, such as `/orders/{order}`, when available; command-line
queries have no route. For example, `/orders/123?token=abc` is recorded as
`/orders/{order}?[REDACTED]` by default. Set `QUERYSPY_RECORD_PATH_VALUES=true`
to record actual paths, or `QUERYSPY_RECORD_QUERY_STRING_VALUES=true` to record
full query strings. Both can expose sensitive information. SQL bindings are
redacted by default; set `QUERYSPY_RECORD_BINDINGS=true` to store them in the
database and log. Values written directly into SQL are recorded as part of the SQL.
Existing records are not changed by these settings.

Repeated slow queries with identical SQL and the same source location are grouped
within a single web request. The count includes recorded slow queries only; faster
queries are not counted. N+1 summaries and entries recorded before this feature
remain separate. SQL with different literal values is not grouped automatically.
The **Repetitions** column shows the count. For a group of slow queries, **Slowest**
is the longest individual execution and **Total** is the sum of recorded execution
times. For an N+1 summary, **Total** is the combined time of its detected executions.

The dashboard is accessible in the `local` environment. In other environments,
define a `viewQuerySpy` gate in your application to authorize access. For example,
in `AppServiceProvider::boot()`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('viewQuerySpy', fn ($user) => $user?->is_admin === true);
```

Ensure your authentication middleware runs before the dashboard when access
depends on the logged-in user. Query data may contain sensitive information.

### Seeding demo data (for testing)

QuerySpy ships with a seeder that inserts fake slow-query rows into the
`query_spy_entries` table, so you can test the dashboard, export, and analyze
features without having to generate real slow queries first.

Run it with:

```
php artisan db:seed --class="QuerySpy\Database\Seeders\QuerySpySeeder"
```

This inserts 40 sample slow queries, one possible N+1 entry, and 10 repeated
slow queries from one request. Use `php artisan queryspy:clear` to wipe them again.

> **Note:** The seeder namespace is registered in the package's `composer.json`
> autoload. If you change the package's `composer.json`, run
> `composer update sararzbn/queryspy` so the app picks up the changes.

## 🛠️ CLI Commands

Export queries:

```
php artisan queryspy:export --format=csv
php artisan queryspy:export --format=json
```

Clear all recorded slow queries (empties the database table and the log file):

```
php artisan queryspy:clear
```

Analyze recorded slow queries in the terminal (slowest first):

```
php artisan queryspy:analyze
```

Prune old entries so the table doesn't grow forever (uses `retention_days`, default 7):

```
php artisan queryspy:prune
php artisan queryspy:prune --days=30
```

Schedule it in `routes/console.php` (or your scheduler) to run automatically:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('queryspy:prune')->daily();
```

## ⏱️ Measuring overhead

Run the manual benchmark from a development checkout after `composer install`:

```bash
vendor/bin/phpunit benchmarks/QueryOverheadTest.php
```

It runs 200 `SELECT 1` queries in each case and reports the median of five
rounds: QuerySpy disabled, enabled without recording slow queries, and enabled
with every query recorded. The disabled case still has QuerySpy installed.
It uses an in-memory SQLite database, with N+1 detection disabled and no HTTP
route. It includes database and logging work when recording, but does not measure
a complete web request or other database drivers. It writes benchmark records
and logs to the Testbench application; use a development checkout only.

One local run on PHP 8.4.23 produced 1.77 ms disabled, 10.87 ms enabled, and
130.91 ms recording per 200 queries. These are illustrative measurements, not
production guarantees; results depend on hardware, database, queries and setup.
Benchmark your own application before enabling QuerySpy in production.

## 🧩 Roadmap

These are ideas for future releases, not features available today. The order can change as we learn from users.

### 1. Make the package safe and reliable

- [ ] Test supported PHP and Laravel versions and common databases in CI.
- [ ] Document production setup, access control, data retention and troubleshooting.

### 2. Make problems easier to understand

- [ ] Group similar queries even when their values differ.
- [ ] Show the application file and line responsible for a query when available.
- [ ] Improve suggestions, explain why each one applies and reduce incorrect warnings.
- [ ] Let users ignore known or intentional warnings.
- [ ] Add a summary of routes with the most queries and database time.

### 3. Catch problems in tests

- [ ] Add test helpers to limit query counts and detect possible N+1 issues.
- [ ] Allow teams to record existing issues and fail tests only for new ones.
- [ ] Provide a CI example and a machine-readable report.

### 4. Add deeper analysis

- [ ] Offer optional database query-plan analysis to help investigate slow queries.
- [ ] Suggest possible indexes using available evidence and explain their trade-offs.
- [ ] Improve monitoring for queue jobs and Artisan commands.
- [ ] Explore integrations with Laravel Pulse and other monitoring tools.

### 5. Help developers adopt and contribute

- [ ] Add a changelog, upgrade instructions, contribution guide and security policy.
- [ ] Add a small example application and a short dashboard demonstration.
- [ ] Publish clear compatibility information and automate release checks.

## 👩‍💻 Author

Created with ❤️ by [Sara Rouzbahani](https://github.com/sararzbn)

## 📄 License

MIT License
