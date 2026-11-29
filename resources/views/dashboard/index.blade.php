@extends('layout.admin')

@section('title', 'Dashboard')

@section('lede', 'Signed in as '.auth()->user()->name.'.')

@section('admin-content')
    <div data-dashboard-body>
        @if($stats)
            <div class="space-y-8">
                @foreach($stats as $group => $items)
                    <section aria-labelledby="stats-{{ Str::slug($group) }}">
                        <h2 id="stats-{{ Str::slug($group) }}" class="text-[15px] font-semibold text-foreground">{{ $group }}</h2>
                        <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                            @foreach($items as $item)
                                <div class="rounded-2xl border border-border bg-surface px-4 py-4">
                                    <dt class="text-[13px] text-muted-foreground">{{ $item['label'] }}</dt>
                                    <dd class="mt-1 text-[26px] leading-none font-semibold tabular-nums text-foreground" data-stat="{{ $item['key'] }}">{{ $item['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endforeach
                <p class="text-[13px] text-muted-foreground">Page views count visits to public pages, not signed-in pages or bots. Counting started with this release.</p>
            </div>
        @elseif(auth()->user()->canAny(['workbook.manage', 'workbook.delete', 'workbook.view_own']))
            <p class="text-[14.5px] text-foreground">Your tools are in the menu.</p>
        @else
            <p class="text-[14.5px] text-foreground">No tools are assigned to you yet. A Platform Admin assigns them when you need them.</p>
        @endif
    </div>
    <span data-dashboard-body-end hidden></span>
@endsection
