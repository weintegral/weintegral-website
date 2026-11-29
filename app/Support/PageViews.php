<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts Page views of the public site per day. A Page view is a
 * successful GET for an HTML page outside the signed-in area, from
 * something that doesn't call itself a bot. Nothing about the visitor
 * is stored, only the day's total.
 */
class PageViews
{
    /** Path prefixes that belong to the signed-in area or to tooling, never counted. */
    private const EXCLUDED_PREFIXES = [
        'dashboard', 'profile', 'account-status', 'user', 'two-factor-challenge',
        'telescope', 'log-viewer', 'api', 'build',
    ];

    public function shouldCount(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return false;
        }

        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }

        if (Str::contains(strtolower((string) $request->userAgent()), ['bot', 'crawl', 'spider', 'slurp', 'preview'])) {
            return false;
        }

        $first = explode('/', trim($request->path(), '/'))[0];

        return ! in_array($first, self::EXCLUDED_PREFIXES, true);
    }

    public function record(): void
    {
        DB::table('page_views')->upsert(
            [['date' => Carbon::today()->toDateString(), 'views' => 1]],
            ['date'],
            ['views' => DB::raw('page_views.views + 1')],
        );
    }

    /**
     * Page views per day over the last $days days, oldest first, with a zero
     * for each day nobody visited.
     *
     * @return array<string, int> date (Y-m-d) => views
     */
    public function dailyFor(int $days): array
    {
        $start = Carbon::today()->subDays($days - 1);
        $counts = DB::table('page_views')->where('date', '>=', $start->toDateString())->pluck('views', 'date');

        $series = [];
        for ($day = $start->copy(); $day->lte(Carbon::today()); $day->addDay()) {
            $series[$day->toDateString()] = (int) ($counts[$day->toDateString()] ?? 0);
        }

        return $series;
    }

    /**
     * Page views over the last $days days, today included.
     */
    public function lastDays(int $days): int
    {
        return (int) DB::table('page_views')
            ->where('date', '>=', Carbon::today()->subDays($days - 1)->toDateString())
            ->sum('views');
    }
}
