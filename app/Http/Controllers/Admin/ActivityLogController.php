<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\ActivityLogEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Read-only activity log. Entries render from their stored snapshots, so they
 * stay readable after the actor or subject is deleted.
 */
class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        // Filter by User id: entries they made, or entries about them.
        $userId = filter_var($request->query('user'), FILTER_VALIDATE_INT) ?: null;

        $entries = ActivityLogEntry::query()
            ->when($userId, fn ($query) => $query->where(fn ($query) => $query
                ->where('actor_id', $userId)
                ->orWhere(fn ($query) => $query->where('subject_type', 'user')->where('subject_id', $userId))))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.activity.index', [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'selectedUser' => $userId,
            'entries' => $entries->through(fn (ActivityLogEntry $entry) => [
                'when' => $entry->created_at,
                'actor' => $entry->actor_name,
                'by_system' => $entry->bySystem(),
                'action' => $this->actionLabel($entry->getRawOriginal('action')),
                'subject_type' => Str::headline($entry->subject_type),
                'subject' => $entry->subject_name,
                'details' => $this->detailLines($entry->details ?? []),
            ]),
        ]);
    }

    /**
     * Read the raw value so an action this code doesn't know yet still renders.
     */
    private function actionLabel(string $value): string
    {
        return ActivityAction::tryFrom($value)?->label() ?? Str::headline(str_replace('.', ' ', $value));
    }

    /**
     * Flatten any details payload into "Key: value" lines.
     *
     * @return list<string>
     */
    private function detailLines(array $details): array
    {
        return collect($details)
            ->map(fn ($value, $key) => Str::headline((string) $key).': '.$this->detailValue($value))
            ->values()
            ->all();
    }

    private function detailValue(mixed $value): string
    {
        return match (true) {
            is_array($value) => $value === [] ? 'none' : collect($value)->map(fn ($v) => $this->detailValue($v))->implode(', '),
            is_bool($value) => $value ? 'yes' : 'no',
            $value === null => 'none',
            default => (string) $value,
        };
    }
}
