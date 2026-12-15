@extends('queryspy::layout')

@section('content')
    <section class="panel" aria-labelledby="queries-heading">
    <div class="panel-heading"><div><h2 id="queries-heading">Recorded queries</h2><p>Repetitions count recorded slow queries or detected N+1 occurrences within one request. Sorting by time uses the slowest execution for slow queries and total time for N+1.</p></div><span class="count">{{ $entries->total() }} results</span></div>
    <form method="GET" class="filters">
        <label class="filter-field">SQL <input type="text" name="search" placeholder="Search SQL..." value="{{ $search ?? '' }}" /></label>
        <label class="filter-field">Source <input type="text" name="source" placeholder="Filter by source..." value="{{ $sourceFilter ?? '' }}" /></label>
        <label class="filter-field">Min time (ms) <input type="number" name="min_time" placeholder="e.g. 300" value="{{ $minTime ?? '' }}" /></label>
        <label class="filter-field">Type <select name="type">
            <option value="">All types</option>
            <option value="slow" @selected($type === 'slow')>Slow query</option>
            <option value="n_plus_one" @selected($type === 'n_plus_one')>Possible N+1</option>
        </select></label>
        <label class="filter-field">Sort by <select name="sort">
            <option value="newest" @selected($sort === 'newest')>Newest first</option>
            <option value="slowest" @selected($sort === 'slowest')>Highest displayed time</option>
        </select></label>
        <label class="filter-field">From <input type="date" name="date_from" value="{{ old('date_from', $dateFrom ?? '') }}" /></label>
        <label class="filter-field">To <input type="date" name="date_to" value="{{ old('date_to', $dateTo ?? '') }}" /></label>
        <button type="submit">Filter</button>
        <a class="reset-link" href="{{ url()->current() }}">Reset</a>
    </form>
    @if ($errors->has('date_from') || $errors->has('date_to'))
        <div role="alert" style="padding: 0 24px 20px; color: #fca5a5; font-size: 13px;">
            Please choose valid dates, with the end date on or after the start date.
        </div>
    @endif

    <section class="route-summary" aria-labelledby="route-summary-heading">
        <h3 id="route-summary-heading">Recorded slow queries by route</h3>
        <p>Up to 10 routes, sorted by total time of recorded slow executions. Active filters apply. Fast queries and N+1 summaries are not included.</p>
        @if ($routeSummary->isNotEmpty())
            <div class="table-wrap"><table>
                <thead><tr><th>Route</th><th>Recorded slow executions</th><th>Total recorded slow time</th></tr></thead>
                <tbody>
                @foreach ($routeSummary as $route)
                    <tr><td>{{ $route->route }}</td><td>{{ $route->slow_count }}</td><td class="duration">{{ round($route->total_time_ms, 2) }} ms</td></tr>
                @endforeach
                </tbody>
            </table></div>
        @else
            <p>No recorded slow queries with a route match the current filters.</p>
        @endif
    </section>

    @if (count($entries))
        <div class="table-wrap"><table>
            <thead>
            <tr>
                <th>Time (ms)</th>
                <th>Recorded at</th>
                <th>SQL</th>
                <th>Type</th>
                <th>Repetitions</th>
                <th>Route</th>
                <th>Source</th>
                <th>Suggestion</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($entries as $entry)
                <tr>
                    <td class="duration">
                        @if ($entry['type'] === 'n_plus_one')
                            Total: {{ $entry['time'] }} ms
                        @elseif ($entry['repetitions'] > 1)
                            Slowest: {{ $entry['time'] }} ms<br><small>Total: {{ $entry['total_time'] }} ms</small>
                        @else
                            {{ $entry['time'] }} ms
                        @endif
                    </td>
                    <td class="date">{{ $entry['created_at'] }}</td>
                    <td class="sql-cell">
                        <code>{{ $entry['sql'] }}</code>
                        <button type="button" class="copy-sql" aria-label="Copy SQL" hidden>Copy SQL</button>
                        <span class="copy-status" role="status" aria-live="polite"></span>
                    </td>
                    <td>
                        @if ($entry['type'] === 'n_plus_one')
                            <span class="badge n-plus-one">Possible N+1</span>
                        @else
                            <span class="badge">Slow query</span>
                        @endif
                    </td>
                    <td>
                        {{ $entry['type'] === 'n_plus_one' ? ($entry['occurrences'] ?? '—') : $entry['repetitions'] }}
                        @if ($entry['type'] === 'slow' && $entry['repetitions'] > 1)
                            <br><a class="detail-link" href="{{ route('queryspy.entries.show', array_merge(request()->except('page'), ['id' => $entry['id']])) }}">View executions</a>
                        @endif
                    </td>
                    <td>{{ $entry['route'] ?? '—' }}</td>
                    <td>{{ $entry['source'] }}@if($entry['line']):{{ $entry['line'] }}@endif</td>
                    <td class="suggestion">{{ $entry['suggestion'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $entries->links('queryspy::pagination') }}
    @else
        <div class="empty"><strong>No queries found</strong><p>Try adjusting your filters, or check back after queries are recorded.</p></div>
    @endif
    </section>
    <script>
        document.querySelectorAll('.copy-sql').forEach((button) => {
            button.hidden = false;
            button.addEventListener('click', async () => {
                const cell = button.closest('.sql-cell');
                const status = cell.querySelector('.copy-status');

                if (!navigator.clipboard || !window.isSecureContext) {
                    status.textContent = 'Copy unavailable. Select the SQL to copy it.';
                    return;
                }

                try {
                    await navigator.clipboard.writeText(cell.querySelector('code').textContent);
                    status.textContent = 'Copied!';
                } catch (error) {
                    status.textContent = 'Copy failed. Select the SQL to copy it.';
                }
            });
        });
    </script>
@endsection
