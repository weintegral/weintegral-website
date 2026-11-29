@extends('layout.admin')

@section('title', 'Dashboard')

@section('lede', 'Signed in as '.auth()->user()->name.'.')

@section('admin-content')
    <div data-dashboard-body>
        @if($stats)
            {{-- Server fallback: headline figures and the same data as tables, replaced by the stat cards and charts once they load. --}}
            <x-island name="DashboardCharts" :props="$charts">
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach($stats as $stat)
                    <div class="rounded-2xl border border-border bg-surface px-4 py-4">
                        <dt class="text-[13px] text-muted-foreground">{{ $stat['label'] }}</dt>
                        <dd class="mt-2 text-[28px] leading-none font-semibold tabular-nums text-foreground" data-stat="{{ $stat['key'] }}">{{ number_format($stat['value']) }}</dd>
                        <dd class="mt-2 text-[12.5px] text-muted-foreground">
                            @isset($stat['noteKey'])
                                <span class="tabular-nums" data-stat="{{ $stat['noteKey'] }}">{{ number_format($stat['noteValue']) }}</span>
                            @endisset
                            {{ $stat['note'] }}
                        </dd>
                    </div>
                @endforeach
            </dl>

                <div class="mt-6 grid gap-4 lg:grid-cols-3">
                    @foreach([
                        'pageViewsDaily' => ['Page views per day, last 30 days', 'Day'],
                        'visitorRequestsWeekly' => ['Visitor requests per week, last 12 weeks', 'Week of'],
                        'visitorRequestsByStatus' => ['Visitor requests by status', 'Status'],
                        'usersByState' => ['Users by state', 'State'],
                    ] as $series => [$caption, $heading])
                        <div class="overflow-x-auto rounded-2xl border border-border bg-surface {{ $series === 'pageViewsDaily' ? 'lg:col-span-3' : '' }}">
                            <table class="w-full text-left text-[13px]">
                                <caption class="px-4 pt-4 text-left font-semibold text-foreground">{{ $caption }}</caption>
                                <thead class="text-muted-foreground"><tr><th class="px-4 py-2 font-medium">{{ $heading }}</th><th class="px-4 py-2 text-right font-medium">Count</th></tr></thead>
                                <tbody>
                                    @foreach($charts[$series] as $point)
                                        <tr class="border-t border-border">
                                            <td class="px-4 py-1.5">{{ $point['label'] }}</td>
                                            <td class="px-4 py-1.5 text-right tabular-nums"{!! isset($point['key']) ? ' data-stat="'.e($point['key']).'"' : '' !!}>{{ $point['value'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            </x-island>
        @elseif(auth()->user()->canAny(['workbook.manage', 'workbook.delete', 'workbook.view_own']))
            <p class="text-[14.5px] text-foreground">Your tools are in the menu.</p>
        @else
            <p class="text-[14.5px] text-foreground">No tools are assigned to you yet. A Platform Admin assigns them when you need them.</p>
        @endif
    </div>
    <span data-dashboard-body-end hidden></span>
@endsection
