@extends('queryspy::layout')

@section('content')
    <form method="GET" style="margin-bottom: 1rem;">
        <input type="text" name="search" placeholder="Search SQL..." value="{{ $search ?? '' }}" />
        <input type="text" name="source" placeholder="Filter by source..." value="{{ $sourceFilter ?? '' }}" />
        <input type="number" name="min_time" placeholder="Min time (ms)" value="{{ $minTime ?? '' }}" />
        <select name="type" aria-label="Query type">
            <option value="">All types</option>
            <option value="slow" @selected($type === 'slow')>Slow query</option>
            <option value="n_plus_one" @selected($type === 'n_plus_one')>Possible N+1</option>
        </select>
        <button type="submit">Filter</button>
        <a href="{{ url()->current() }}">Reset</a>
    </form>

    @if (count($entries))
        <table>
            <thead>
            <tr>
                <th>Time (ms)</th>
                <th>Recorded at</th>
                <th>SQL</th>
                <th>Type</th>
                <th>Source</th>
                <th>Suggestion</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($entries as $entry)
                <tr>
                    <td>{{ $entry['time'] }}</td>
                    <td>{{ $entry['created_at'] }}</td>
                    <td><code>{{ $entry['sql'] }}</code></td>
                    <td>
                        @if ($entry['type'] === 'n_plus_one')
                            Possible N+1 — {{ $entry['occurrences'] }} occurrences
                        @else
                            Slow query
                        @endif
                    </td>
                    <td>{{ $entry['source'] }}@if($entry['line']):{{ $entry['line'] }}@endif</td>
                    <td>{{ $entry['suggestion'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $entries->links() }}
    @else
        <p>No slow queries found.</p>
    @endif
@endsection
