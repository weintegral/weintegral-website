<?php

namespace Tests\Unit;

use App\Support\WorkbookFilter;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

/**
 * The guarantee a Consultant's own view relies on: datesOnly() keeps the
 * date range and drops any Consultant or Vendor taken from the URL.
 */
class WorkbookFilterTest extends TestCase
{
    public function test_dates_only_drops_the_consultant_and_vendor_from_the_query(): void
    {
        $filter = WorkbookFilter::fromRequest(Request::create('/', 'GET', [
            'from' => '2026-02-01', 'to' => '2026-02-28', 'consultant' => '7', 'vendor' => '9',
        ]))->datesOnly();

        $this->assertSame('2026-02-01', $filter->from);
        $this->assertSame('2026-02-28', $filter->to);
        $this->assertNull($filter->consultantId);
        $this->assertNull($filter->vendorId);
    }
}
