<?php

namespace QuerySpy\Http\Controllers;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Controller;
use QuerySpy\Models\QuerySpyEntry;
use QuerySpy\Support\helpers;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * @return Factory|View|Application|\Illuminate\View\View|object
     */
    public function index()
    {
        // Applications may define this gate to grant access outside local.
        if (!app()->environment('local') && !\Illuminate\Support\Facades\Gate::allows('viewQuerySpy')) {
            abort(403);
        }

        if (!Schema::hasTable('query_spy_entries') || !Schema::hasColumn('query_spy_entries', 'request_id')) {
            return view('queryspy::dashboard-not-ready');
        }

        $search = request('search');
        $minTime = request('min_time');
        $sourceFilter = request('source');
        $type = request('type');

        $query = QuerySpyEntry::query();

        if ($search) {
            $query->where('sql', 'like', "%$search%");
        }

        if ($minTime) {
            $query->where('time_ms', '>=', (float)$minTime);
        }

        if ($sourceFilter) {
            $query->where('source_file', 'like', "%$sourceFilter%");
        }

        if (in_array($type, ['slow', 'n_plus_one'], true)) {
            $query->where('type', $type);
        }

        // Keep legacy entries and N+1 summaries separate; group only identical
        // slow SQL from the same request and source location.
        $query->selectRaw('MIN(id) as id, sql, type, request_id, source_file, source_line, route, MAX(occurrences) as occurrences, COUNT(*) as repetitions, MAX(time_ms) as time_ms, SUM(time_ms) as total_time_ms, MAX(created_at) as created_at')
            ->groupBy('sql', 'type', 'request_id', 'source_file', 'source_line', 'route')
            ->groupByRaw("CASE WHEN request_id IS NULL OR type <> 'slow' THEN id ELSE NULL END")
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $entries = $query->paginate(20)->withQueryString();
        $entries->getCollection()->transform(function ($entry) {
            return [
                'sql' => $entry->sql,
                'type' => $entry->type,
                'occurrences' => $entry->occurrences,
                'time' => round($entry->time_ms, 2),
                'total_time' => round($entry->total_time_ms, 2),
                'repetitions' => $entry->repetitions,
                'created_at' => $entry->created_at?->format('Y-m-d H:i:s') ?? 'unknown',
                'source' => $entry->source_file ?? 'unknown',
                'line' => $entry->source_line,
                'route' => $entry->route,
                'suggestion' => helpers::getSuggestionForQuery($entry->sql),
            ];
        });

        return view('queryspy::dashboard', [
            'entries' => $entries,
            'search' => $search,
            'minTime' => $minTime,
            'sourceFilter' => $sourceFilter,
            'type' => $type,
        ]);
    }

}
