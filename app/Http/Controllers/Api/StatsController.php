<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyStat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    /**
     * KPI cards: totals for the selected range plus % change vs the previous range.
     */
    public function overview(Request $request): JsonResponse
    {
        $range = $this->range($request);

        // Current window: last N days up to today; previous window ends the day before it starts
        $current = $this->totals(now()->subDays($range - 1), now());
        $previous = $this->totals(now()->subDays($range * 2 - 1), now()->subDays($range));

        $metrics = [];
        foreach (['logins', 'signups', 'reports_generated'] as $metric) {
            $metrics[$metric] = [
                'value' => (int) $current->$metric,
                'change_pct' => $this->changePct((int) $previous->$metric, (int) $current->$metric),
            ];
        }

        $metrics['active_projects'] = [
            'value' => (int) DailyStat::latest('date')->value('active_projects'),
            'change_pct' => null,
        ];

        return response()->json(['range_days' => $range, 'metrics' => $metrics]);
    }

    /**
     * Time series for the activity line chart.
     */
    public function activity(Request $request): JsonResponse
    {
        $range = $this->range($request);

        $series = DailyStat::where('date', '>=', now()->subDays($range)->toDateString())
            ->orderBy('date')
            ->get(['date', 'logins', 'signups'])
            ->map(fn ($row) => [
                'date' => $row->date->toDateString(),
                'logins' => $row->logins,
                'signups' => $row->signups,
            ]);

        return response()->json(['range_days' => $range, 'series' => $series]);
    }

    private function range(Request $request): int
    {
        return in_array((int) $request->query('range'), [7, 30, 90], true)
            ? (int) $request->query('range')
            : 30;
    }

    private function totals($from, $to): object
    {
        // startOfDay/endOfDay keeps the boundary days included on both MySQL (DATE) and SQLite (text)
        return DailyStat::whereBetween('date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('COALESCE(SUM(logins),0) as logins, COALESCE(SUM(signups),0) as signups, COALESCE(SUM(reports_generated),0) as reports_generated')
            ->first();
    }

    private function changePct(int $previous, int $current): ?float
    {
        if ($previous === 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }
}
