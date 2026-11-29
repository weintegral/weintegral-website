@extends('layout.admin')

@php($split = $entry->split())

@section('title', 'Workbook entry')
@section('lede', $entry->describe())

@section('admin-content')
    <dl class="grid max-w-xl gap-x-6 gap-y-3 text-[14.5px] sm:grid-cols-2">
        @foreach(array_filter([
            'Vendor amount' => \App\Support\Money::format($split->vendorAmount),
            'Margin' => auth()->user()->can('workbook.view_revenue') ? \App\Support\Money::format($split->margin) : null,
            'Consultant payout' => \App\Support\Money::format($split->consultantPayout),
        ]) as $label => $value)
            <div>
                <dt class="text-[13px] text-muted-foreground">{{ $label }}</dt>
                <dd class="font-medium text-foreground">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @can('workbook.manage')
        <div class="mt-10 max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
            <h2 class="font-sans text-[18px] font-semibold text-foreground">Edit entry</h2>
            <form method="POST" action="{{ route('workbook.entries.update', $entry) }}" class="mt-6 space-y-5">
                @csrf
                @method('PUT')
                @include('workbook.entries.fields')
                @if(! auth()->user()->is_platform_admin && auth()->user()->can('workbook.view_revenue'))
                    <p class="text-[13px] text-muted-foreground">This entry's Margin rate is {{ \App\Support\MarginRate::display($entry->margin_rate) }}%. Margin and Consultant payout are worked out from it.</p>
                @endif
                <x-button type="submit">Save entry</x-button>
            </form>
        </div>
    @endcan

    @if(auth()->user()->is_platform_admin)
        <div class="mt-10">
            @include('workbook.entries.margin-rate-form')
        </div>
    @endif

    @can('workbook.delete')
        <div class="mt-8 max-w-xl border-t border-border pt-6">
            {{-- Destructive: the real submit sits behind an in-page confirmation step. --}}
            <details class="group">
                <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-lg border border-border bg-surface px-4 text-[13.5px] font-medium text-foreground hover:bg-warm-hover">Delete entry…</summary>
                <div class="mt-3 rounded-lg border border-border bg-muted p-4">
                    <p class="text-[14px] text-foreground">Delete the Workbook entry for {{ $entry->describe() }}? The activity log keeps a record of it.</p>
                    <form method="POST" action="{{ route('workbook.entries.destroy', $entry) }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="outline">Yes, delete entry</x-button>
                    </form>
                </div>
            </details>
        </div>
    @endcan

    <p class="mt-6"><a href="{{ route('workbook.entries.index') }}" class="text-[14px] font-medium text-sage hover:underline">Back to the Workbook</a></p>
@endsection
