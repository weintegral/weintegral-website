@extends('layout.admin')

@section('title', 'Workbook')
@section('lede', 'Every Workbook entry: what each Vendor pays WeIntegral for a Consultant\'s work, split into Margin and Consultant payout.')

@section('admin-content')
    @include('workbook.entries.filter-form', ['action' => route('workbook.entries.index')])
    @include('workbook.entries.table', ['empty' => $filter->isActive() ? 'No Workbook entries match these filters.' : 'There are no Workbook entries yet.', 'editable' => true])

    @can('workbook.manage')
        <div class="mt-14 max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
            <h2 class="font-sans text-[18px] font-semibold text-foreground">New Workbook entry</h2>
            @if($vendors->isEmpty())
                <p class="mt-4 text-[14.5px] text-muted-foreground">Add a Vendor on the <a href="{{ route('workbook.vendors.index') }}" class="font-medium text-sage hover:underline">Vendors</a> page first.</p>
            @else
                <form method="POST" action="{{ route('workbook.entries.store') }}" class="mt-6 space-y-5">
                    @csrf
                    @include('workbook.entries.fields')
                    @if(\App\Enums\WorkbookColumn::marginIsVisibleTo(auth()->user()))
                        <p class="text-[13px] text-muted-foreground">
                            The Margin rate is {{ \App\Support\MarginRate::display($marginRate) }}%. Margin and Consultant payout are worked out from it.
                            @if(auth()->user()->is_platform_admin)
                                <a href="{{ route('workbook.margin-rate.edit') }}" class="font-medium text-sage hover:underline">Change the default</a>
                            @endif
                        </p>
                    @endif
                    <x-button type="submit">Add entry</x-button>
                </form>
            @endif
        </div>
    @endcan
@endsection
