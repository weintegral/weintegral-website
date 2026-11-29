<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Models\VisitorRequest;
use App\Support\PageViews;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * The Dashboard. Platform Admins see site-wide stats as headline figures
 * and charts: Users by state, Page views of the public site and Visitor
 * requests from the contact form. Everyone else sees a short note; their
 * links are in the sidebar.
 */
class DashboardController extends Controller
{
    /** Visitor request statuses, in the order they move through. */
    private const VISITOR_REQUEST_STATUSES = ['active' => 'Active', 'progress' => 'In progress', 'resolved' => 'Resolved', 'archived' => 'Archived'];

    private const USER_STATES = ['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected', 'deactivated' => 'Deactivated', '' => 'Unverified'];

    public function __invoke(Request $request, PageViews $pageViews): View
    {
        if (! $request->user()->is_platform_admin) {
            return view('dashboard.index', ['stats' => null, 'charts' => null]);
        }

        $usersByStatus = User::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $requestsByStatus = VisitorRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $recentRequests = VisitorRequest::query()->where('created_at', '>=', now()->subDays(30))->count();

        $stats = [
            ['key' => 'users.total', 'label' => 'Users', 'value' => $usersByStatus->sum(), 'note' => 'approved', 'noteKey' => 'users.approved', 'noteValue' => (int) ($usersByStatus[AccountStatus::Approved->value] ?? 0)],
            ['key' => 'users.pending', 'label' => 'Pending Signups', 'value' => (int) ($usersByStatus[AccountStatus::Pending->value] ?? 0), 'note' => 'awaiting approval'],
            ['key' => 'page_views.today', 'label' => 'Page views today', 'value' => $pageViews->lastDays(1), 'note' => 'in the last 7 days', 'noteKey' => 'page_views.last_7_days', 'noteValue' => $pageViews->lastDays(7)],
            ['key' => 'page_views.last_30_days', 'label' => 'Page views, 30 days', 'value' => $pageViews->lastDays(30), 'note' => 'public pages only'],
            ['key' => 'visitor_requests.last_30_days', 'label' => 'Visitor requests, 30 days', 'value' => $recentRequests, 'note' => 'all time', 'noteKey' => 'visitor_requests.total', 'noteValue' => $requestsByStatus->sum()],
            ['key' => 'visitor_requests.active', 'label' => 'Open Visitor requests', 'value' => (int) ($requestsByStatus['active'] ?? 0), 'note' => 'not yet picked up'],
        ];

        $charts = [
            'pageViewsDaily' => collect($pageViews->dailyFor(30))
                ->map(fn (int $views, string $date) => ['label' => Carbon::parse($date)->format('M j'), 'value' => $views])
                ->values()->all(),
            'visitorRequestsWeekly' => $this->visitorRequestsWeekly(12),
            'trends' => [
                'pageViews' => array_values($pageViews->dailyFor(60)),
                'visitorRequests' => $this->createdPerDay(VisitorRequest::query(), 60),
                'users' => $this->createdPerDay(User::query(), 60),
            ],
            'openVisitorRequests' => (int) ($requestsByStatus['active'] ?? 0),
            'pendingSignups' => (int) ($usersByStatus[AccountStatus::Pending->value] ?? 0),
            'visitorRequestsByStatus' => collect(self::VISITOR_REQUEST_STATUSES)
                ->map(fn (string $label, string $status) => ['key' => "visitor_requests.$status", 'label' => $label, 'value' => (int) ($requestsByStatus[$status] ?? 0)])
                ->values()->all(),
            'usersByState' => collect(self::USER_STATES)
                ->map(fn (string $label, string $status) => ['key' => 'users.state.'.($status ?: 'unverified'), 'label' => $label, 'value' => (int) ($usersByStatus[$status] ?? 0)])
                ->values()->all(),
        ];

        return view('dashboard.index', ['stats' => $stats, 'charts' => $charts]);
    }

    /**
     * Records created per day over the last $days days, oldest first, zero-filled.
     *
     * @return list<int>
     */
    private function createdPerDay(Builder $query, int $days): array
    {
        $start = Carbon::today()->subDays($days - 1);
        $counts = $query->where('created_at', '>=', $start)->pluck('created_at')
            ->countBy(fn ($createdAt) => Carbon::parse($createdAt)->toDateString());

        $series = [];
        for ($day = $start->copy(); $day->lte(Carbon::today()); $day->addDay()) {
            $series[] = (int) ($counts[$day->toDateString()] ?? 0);
        }

        return $series;
    }

    /**
     * Visitor requests per week (weeks start Monday), oldest first, zero-filled.
     *
     * @return list<array{label: string, value: int}>
     */
    private function visitorRequestsWeekly(int $weeks): array
    {
        $start = Carbon::today()->startOfWeek()->subWeeks($weeks - 1);
        $dates = VisitorRequest::query()->where('created_at', '>=', $start)->pluck('created_at');

        $counts = $dates->countBy(fn ($createdAt) => Carbon::parse($createdAt)->startOfWeek()->toDateString());

        $series = [];
        for ($week = $start->copy(); $week->lte(Carbon::today()); $week->addWeek()) {
            $series[] = ['label' => $week->format('M j'), 'value' => (int) ($counts[$week->toDateString()] ?? 0)];
        }

        return $series;
    }
}
