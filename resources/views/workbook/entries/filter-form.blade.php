{{--
    The GET filter form for a Workbook table. Pass:
      $action       the URL the table lives at
      $filter       App\Support\WorkbookFilter currently applied
      $consultants  (optional) Users to offer in a Consultant select
      $vendors      (optional) Vendors to offer in a Vendor select
    Leave out $consultants and $vendors for a date-range-only form, such as
    a Consultant's own view.
--}}
<form method="GET" action="{{ $action }}" class="mb-6 flex flex-wrap items-end gap-3">
    @foreach([['from', 'From'], ['to', 'To']] as [$name, $label])
        <label class="grid gap-1.5 text-[13.5px] font-medium text-foreground">
            {{ $label }}
            <input type="date" name="{{ $name }}" value="{{ $filter->{$name} }}" class="rounded-lg border border-border bg-surface px-3 py-2 text-[14px] font-normal">
        </label>
    @endforeach
    @foreach(array_filter([
        ['consultant', 'Consultant', 'Every Consultant', $consultants ?? null, $filter->consultantId],
        ['vendor', 'Vendor', 'Every Vendor', $vendors ?? null, $filter->vendorId],
    ], fn ($select) => $select[3] !== null) as [$name, $label, $all, $options, $selected])
        <label class="grid gap-1.5 text-[13.5px] font-medium text-foreground">
            {{ $label }}
            <select name="{{ $name }}" class="rounded-lg border border-border bg-surface px-3 py-2 text-[14px] font-normal">
                <option value="">{{ $all }}</option>
                @foreach($options as $option)
                    <option value="{{ $option->id }}" @selected($selected === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
    @endforeach
    <button type="submit" class="rounded-lg bg-sage px-4 py-2 text-[13.5px] font-medium text-white">Filter</button>
    @if($filter->isActive())
        <a href="{{ $action }}" class="py-2 text-[13.5px] text-sage hover:underline">Clear filters</a>
    @endif
</form>
