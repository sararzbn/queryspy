@extends('queryspy::layout')

@section('content')
    <a class="detail-link" href="{{ url('queryspy') }}{{ $dashboardQuery ? '?' . http_build_query($dashboardQuery) : '' }}">← Back to queries</a>
    <section class="panel" aria-labelledby="executions-heading">
        <div class="panel-heading">
            <div><h2 id="executions-heading">Individual executions</h2><p>Recorded slow executions from the same request and source. Active time and date filters still apply.</p></div>
            <span class="count">{{ $executions->total() }} executions</span>
        </div>
        <div class="detail-sql"><code>{{ $entry->sql }}</code></div>
        @if ($executions->count())
            <div class="table-wrap"><table>
                <thead><tr><th>Recorded at</th><th>Duration</th></tr></thead>
                <tbody>
                @foreach ($executions as $execution)
                    <tr><td class="date">{{ $execution->created_at?->format('Y-m-d H:i:s') ?? 'unknown' }}</td><td class="duration">{{ round($execution->time_ms, 2) }} ms</td></tr>
                @endforeach
                </tbody>
            </table></div>
            {{ $executions->links('queryspy::pagination') }}
        @else
            <div class="empty"><strong>No executions found</strong><p>Try changing the active filters.</p></div>
        @endif
    </section>
@endsection
