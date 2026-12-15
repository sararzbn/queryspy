# 🕵️ QuerySpy – Laravel Slow Query Profiler

[![tests](https://github.com/sararzbn/queryspy/actions/workflows/tests.yml/badge.svg)](https://github.com/sararzbn/queryspy/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/sararzbn/queryspy.svg)](https://packagist.org/packages/sararzbn/queryspy)
[![License](https://img.shields.io/packagist/l/sararzbn/queryspy.svg)](https://packagist.org/packages/sararzbn/queryspy)

**QuerySpy** is a developer-friendly profiler for Laravel that captures slow SQL queries and suggests optimizations.

![QuerySpy dashboard showing slow queries and filters](docs/dashboard.png)

Supports Laravel 11, 12, and 13. Laravel 13 requires PHP 8.3 or later.

## 🚀 Features

- Records slow database queries when enabled and allowed by your filters
- Detects possible N+1 queries caused by repeated Eloquent relationship loading
- Dark dashboard with search, filters, and pagination
- Records request paths for slow queries and possible N+1 issues
- Groups similar slow queries from the same request and source, showing their count and total time
- Contextual suggestions for common query patterns (e.g. SELECT *, WHERE, LIMIT)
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

QuerySpy also uses a `queryspy` log channel. See [Log channel and retention](#log-channel-and-retention)
for an example channel configuration.

| Option | Default | Description |
|---|---|---|
| `enabled` | `true` | Master switch. Set `QUERYSPY_ENABLED=false` in `.env` to disable capturing entirely. |
| `environments` | `['local', 'staging']` | Only capture queries in these environments. An empty array `[]` means capture everywhere. |
| `threshold` | `300` | Queries slower than this many milliseconds are recorded. Override with `QUERYSPY_THRESHOLD`. |
| `retention_days` | `7` | Default age in days for `queryspy:prune`; override with `QUERYSPY_RETENTION_DAYS`. |
| `routes` | `include: [], exclude: []` | Select route URI patterns to capture or ignore. |
| `connections` | `include: [], exclude: []` | Select database connection names to capture or ignore. |
| `sample_rate` | `100` | Percentage of matched HTTP requests to inspect (`QUERYSPY_SAMPLE_RATE`). |
| `max_queries_per_request` | `null` | Maximum eligible queries inspected per matched HTTP request (`QUERYSPY_MAX_QUERIES_PER_REQUEST`); `null` means unlimited. |
| `record_path_values` | `false` | Record actual request paths instead of route patterns when enabled via `QUERYSPY_RECORD_PATH_VALUES`. |
| `record_bindings` | `false` | Record query binding values in the database and log when enabled via `QUERYSPY_RECORD_BINDINGS`. These values can include sensitive data. |
| `record_query_string_values` | `false` | Record the full query string when enabled via `QUERYSPY_RECORD_QUERY_STRING_VALUES`. |
| `suggestions.ignore` | `[]` | Hide specific suggestion rules for SQL matching configured patterns. |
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
It also summarizes up to 10 routes by the total time of their recorded slow
executions, showing the number of those executions. Active dashboard filters
apply. Fast queries, commands without a route and N+1 summary rows are excluded,
so these figures are not the total number or database time of all queries.
Sampling and per-request limits can make the recorded figures incomplete.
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

Repeated slow queries with the same SQL shape and source location are grouped
within a single web request, including common numeric and quoted-string literals
with different values. SQL with unsupported or ambiguous syntax is grouped only
when its text matches exactly. The dashboard shows an example SQL statement;
the executions page shows the original SQL for each execution. The count includes
recorded slow queries only; faster queries are not counted. Existing entries
without a fingerprint retain exact-SQL grouping, and N+1 summaries remain separate.
Run `php artisan migrate` after upgrading to add the fingerprint column.
The **Repetitions** column shows the count. For a group of slow queries, **Slowest**
is the longest individual execution and **Total** is the sum of recorded execution
times. For an N+1 summary, **Total** is the combined time of its detected executions.

Suggestions identify common SQL patterns and explain why they might matter;
they do not inspect the database query plan or guarantee a faster query. Review
each suggestion against the intended results. Some SQL syntax is intentionally
left without suggestions when it cannot be interpreted safely.

To hide a known suggestion, add its rule and SQL patterns to `config/queryspy.php`:

```php
'suggestions' => [
    'ignore' => [
        'limit' => ['*orders*'], // Hide LIMIT advice for SQL containing "orders".
        'order_by' => ['*'],     // Hide ORDER BY advice for all queries.
    ],
],
```

Available rule names: `select_star`, `missing_where_select`,
`missing_where_write`, `limit`, `multiple_joins`, `order_by` and `not_in`.
Patterns match the entire recorded SQL, ignoring letter case; `*` matches any
number of characters. Matching uses the stored SQL text, which often contains
`?` placeholders rather than binding values. Hiding suggestions changes only
their display, not which queries are recorded or N+1 detection. For grouped
queries, matching uses the example SQL shown in the dashboard. An all-hidden set is labelled
"Suggestions hidden by configuration". Be especially careful when hiding
`missing_where_write`: it warns that an update or deletion may affect every row.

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

## Production setup

QuerySpy does not capture queries in production by default. To enable it, first
publish its configuration and run the migrations as described above, then add
`production` to the `environments` array in `config/queryspy.php`:

```php
'environments' => ['local', 'staging', 'production'],
```

Set `QUERYSPY_ENABLED=true` and choose a threshold appropriate for your app.
If the application uses cached configuration, rebuild the cache after changing
configuration or `.env` values. Consider the route/connection filters, HTTP
sampling and per-request query limit described in the configuration section;
these can reduce work but may cause issues to be missed. Measure the impact on
your own application before enabling it for real traffic.

### Dashboard access and sensitive data

Outside `local`, the dashboard denies access unless the application defines and
allows the `viewQuerySpy` gate shown in [Dashboard](#dashboard). Make sure the
application authenticates users before that check and grants access only to
trusted users. Verify both an authorized and an unauthorized account. Captured
SQL, literal values, source paths, optional request details and exports may
contain sensitive data. Limit access to the database, logs and export files as
well as the dashboard.

### Log channel and retention

QuerySpy writes slow-query logs through the `queryspy` Laravel log channel.
Define the channel in `config/logging.php`, for example:

```php
'queryspy' => [
    'driver' => 'single',
    'path' => storage_path('logs/queryspy.log'),
    'level' => 'info',
],
```

Add this entry inside the existing `channels` array. Use the scheduled
`queryspy:prune` command above to delete old database entries. Pruning is not
automatic until scheduled, and it does **not** remove log or export files;
configure log rotation and retention separately for your environment. The
`queryspy:clear` command deletes all QuerySpy database entries and empties the
`storage/logs/queryspy.log` file if present; it does not delete exports. If you
choose another log path or a different channel driver, manage those logs
separately. JSON and CSV exports are stored in `storage/queryspy`.

### Troubleshooting

- **No entries:** check `QUERYSPY_ENABLED`, the current environment, threshold,
  route/connection filters, sampling and the per-request query limit. Fast
  queries below the threshold do not appear as slow queries.
- **Dashboard returns 403:** outside `local`, check the `viewQuerySpy` gate and
  that the user is authenticated before the gate runs.
- **Dashboard says it is not ready:** run `php artisan migrate` on the intended
  database and confirm all QuerySpy migrations have run.
- **Settings appear unchanged:** check the published config and rebuild the
  application's configuration cache if used. Existing records are not updated
  when capture settings change.
- **Logs are missing or go to Laravel's emergency log:** verify the `queryspy`
  log channel exists and its destination is writable.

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

### Make problems easier to understand

- [ ] Explore full per-route query counts and database time, including fast queries.

### Catch problems in tests

- [ ] Add test helpers to limit query counts and detect possible N+1 issues.
- [ ] Allow teams to record existing issues and fail tests only for new ones.
- [ ] Provide a CI example and a machine-readable report.

### Add deeper analysis

- [ ] Offer optional database query-plan analysis to help investigate slow queries.
- [ ] Suggest possible indexes using available evidence and explain their trade-offs.
- [ ] Improve monitoring for queue jobs and Artisan commands.
- [ ] Explore integrations with Laravel Pulse and other monitoring tools.

### Help developers adopt and contribute

- [ ] Add a changelog, upgrade instructions, contribution guide and security policy.
- [ ] Add a small example application and a short dashboard demonstration.
- [ ] Publish clear compatibility information and automate release checks.

## 👩‍💻 Author

Created with ❤️ by [Sara Rouzbahani](https://github.com/sararzbn)

## 📄 License

MIT License
