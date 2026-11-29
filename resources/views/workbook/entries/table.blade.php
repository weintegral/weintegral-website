{{--
    A Workbook table. Pass:
      $entries  WorkbookEntry models (consultant and vendor loaded)
      $columns  list of App\Enums\WorkbookColumn to show, in order
      $totals   App\Support\WorkbookTotals for $entries
      $empty    text shown when there are no entries
      $labels   optional header overrides, keyed by column value
      $editable whether each row links to its entry page (optional, default false)
--}}
@php($editable ??= false)
@if($entries->isEmpty())
    <p class="rounded-2xl border border-border bg-surface px-5 py-8 text-center text-[14.5px] text-muted-foreground">{{ $empty }}</p>
@else
    <div class="overflow-x-auto rounded-2xl border border-border bg-surface">
        <table class="w-full text-left text-[14px]">
            <thead class="border-b border-border bg-soft text-[13px] text-muted-foreground">
                <tr>
                    @foreach($columns as $column)
                        <th scope="col" @class(['px-5 py-3 font-medium', 'text-right' => $column->isAmount()])>{{ ($labels ?? [])[$column->value] ?? $column->label() }}</th>
                    @endforeach
                    @if($editable)
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Entry page</span></th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($entries as $entry)
                    <tr class="border-b border-border last:border-0">
                        @foreach($columns as $column)
                            <td @class(['px-5 py-4', 'whitespace-nowrap text-right tabular-nums' => $column->isAmount(), 'whitespace-nowrap' => ! $column->isAmount()])>{{ $column->cell($entry) }}</td>
                        @endforeach
                        @if($editable)
                            <td class="whitespace-nowrap px-5 py-4 text-right"><a href="{{ route('workbook.entries.edit', $entry) }}" class="font-medium text-sage hover:underline">Open</a></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="border-t border-border bg-soft font-medium text-foreground">
                <tr>
                    @foreach($columns as $column)
                        @if($loop->first)
                            <th scope="row" class="px-5 py-4 text-left">Total</th>
                        @else
                            <td @class(['px-5 py-4', 'whitespace-nowrap text-right tabular-nums' => $column->isAmount()])>{{ $column->total($totals) }}</td>
                        @endif
                    @endforeach
                    @if($editable)
                        <td class="px-5 py-4"></td>
                    @endif
                </tr>
            </tfoot>
        </table>
    </div>
@endif
