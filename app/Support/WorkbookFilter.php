<?php

namespace App\Support;

use App\Models\WorkbookEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters on a Workbook table, read from GET query parameters so a
 * filtered table is shareable and bookmarkable:
 *   from, to   a date range (Y-m-d); keeps entries whose period overlaps it
 *   consultant a Consultant's User id
 *   vendor     a Vendor id
 * Missing or malformed values are ignored rather than rejected. A view
 * scoped to one Consultant takes datesOnly(), so query parameters can never
 * widen it to other Consultants.
 */
final class WorkbookFilter
{
    public function __construct(
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?int $consultantId = null,
        public readonly ?int $vendorId = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            self::date($request->query('from')),
            self::date($request->query('to')),
            self::id($request->query('consultant')),
            self::id($request->query('vendor')),
        );
    }

    /**
     * The same date range with the Consultant and Vendor filters dropped.
     */
    public function datesOnly(): self
    {
        return new self($this->from, $this->to);
    }

    /**
     * @param  Builder<WorkbookEntry>  $query
     * @return Builder<WorkbookEntry>
     */
    public function apply(Builder $query): Builder
    {
        return $query
            ->overlapping($this->from, $this->to)
            ->when($this->consultantId, fn (Builder $query, int $id) => $query->where('consultant_id', $id))
            ->when($this->vendorId, fn (Builder $query, int $id) => $query->where('vendor_id', $id));
    }

    public function isActive(): bool
    {
        return $this->from !== null || $this->to !== null || $this->consultantId !== null || $this->vendorId !== null;
    }

    private static function date(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }

    private static function id(mixed $value): ?int
    {
        return is_string($value) ? (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null) : null;
    }
}
