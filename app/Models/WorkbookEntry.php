<?php

namespace App\Models;

use App\Support\MarginSplit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One Consultant's work for one Vendor over a period, with the Vendor amount
 * (cents) and the Margin rate snapshotted when the entry was added. Margin
 * and Consultant payout are derived through split(), never stored. Written
 * only through App\Services\Workbook.
 *
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int $vendor_amount_cents
 * @property string $margin_rate
 */
class WorkbookEntry extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'vendor_amount_cents' => 'integer',
        'margin_rate' => 'decimal:2',
    ];

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consultant_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * This entry's Vendor amount, Margin and Consultant payout, in cents.
     */
    public function split(): MarginSplit
    {
        return MarginSplit::of($this->vendor_amount_cents, $this->margin_rate);
    }

    /**
     * A readable name for the activity log, e.g.
     * "Jane Doe / Acme Corp, 2026-01-01 to 2026-01-31".
     */
    public function describe(): string
    {
        return "{$this->consultant->name} / {$this->vendor->name}, {$this->start_date->toDateString()} to {$this->end_date->toDateString()}";
    }

    /**
     * Entries whose period overlaps the range from..to (Y-m-d, both
     * inclusive). Either end may be null for an open-ended range.
     */
    public function scopeOverlapping(Builder $query, ?string $from, ?string $to): void
    {
        $query
            ->when($from, fn (Builder $query, string $from) => $query->whereDate('end_date', '>=', $from))
            ->when($to, fn (Builder $query, string $to) => $query->whereDate('start_date', '<=', $to));
    }

    /**
     * Newest period first, then newest entry first.
     */
    public function scopeInWorkbookOrder(Builder $query): void
    {
        $query->orderByDesc('start_date')->orderByDesc('id');
    }
}
