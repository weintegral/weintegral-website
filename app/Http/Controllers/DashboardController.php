<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Models\VisitorRequest;
use App\Support\PageViews;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Dashboard. Platform Admins see site-wide stats: Users by state,
 * Page views of the public site and Visitor requests from the contact
 * form. Everyone else sees a short note; their links are in the sidebar.
 */
class DashboardController extends Controller
{
    /** Visitor request statuses, in the order they move through. */
    private const VISITOR_REQUEST_STATUSES = ['active' => 'Active', 'progress' => 'In progress', 'resolved' => 'Resolved', 'archived' => 'Archived'];

    public function __invoke(Request $request, PageViews $pageViews): View
    {
        $user = $request->user();

        if (! $user->is_platform_admin) {
            return view('dashboard.index', ['stats' => null]);
        }

        $usersByStatus = User::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $requestsByStatus = VisitorRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('dashboard.index', ['stats' => [
            'Users' => [
                ['key' => 'users.total', 'label' => 'All Users', 'value' => $usersByStatus->sum()],
                ['key' => 'users.approved', 'label' => 'Approved', 'value' => (int) ($usersByStatus[AccountStatus::Approved->value] ?? 0)],
                ['key' => 'users.pending', 'label' => 'Pending Signups', 'value' => (int) ($usersByStatus[AccountStatus::Pending->value] ?? 0)],
            ],
            'Page views' => [
                ['key' => 'page_views.today', 'label' => 'Today', 'value' => $pageViews->lastDays(1)],
                ['key' => 'page_views.last_7_days', 'label' => 'Last 7 days', 'value' => $pageViews->lastDays(7)],
                ['key' => 'page_views.last_30_days', 'label' => 'Last 30 days', 'value' => $pageViews->lastDays(30)],
            ],
            'Visitor requests' => [
                ['key' => 'visitor_requests.total', 'label' => 'All', 'value' => $requestsByStatus->sum()],
                ['key' => 'visitor_requests.last_30_days', 'label' => 'Last 30 days', 'value' => VisitorRequest::query()->where('created_at', '>=', now()->subDays(30))->count()],
                ...collect(self::VISITOR_REQUEST_STATUSES)->map(fn (string $label, string $status) => [
                    'key' => "visitor_requests.$status", 'label' => $label, 'value' => (int) ($requestsByStatus[$status] ?? 0),
                ])->values()->all(),
            ],
        ]]);
    }
}
