@extends('layout.admin')

@section('title', 'Workbook')
@section('lede', 'Every Workbook entry: what each Vendor pays WeIntegral for a Consultant\'s work, split into Margin and Consultant payout.')

@section('admin-content')
    @include('workbook.entries.filter-form', ['action' => route('workbook.entries.index')])
    @include('workbook.entries.table', ['empty' => $filter->isActive() ? 'No Workbook entries match these filters.' : 'There are no Workbook entries yet.'])

    <div class="mt-14 max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <h2 class="font-sans text-[18px] font-semibold text-foreground">New Workbook entry</h2>
        @if($vendors->isEmpty())
            <p class="mt-4 text-[14.5px] text-muted-foreground">Add a Vendor on the <a href="{{ route('workbook.vendors.index') }}" class="font-medium text-sage hover:underline">Vendors</a> page first.</p>
        @else
            <form method="POST" action="{{ route('workbook.entries.store') }}" class="mt-6 space-y-5">
                @csrf
                @foreach([['consultant_id', 'Consultant', $consultants], ['vendor_id', 'Vendor', $vendors]] as [$name, $label, $options])
                    <div>
                        <label for="{{ $name }}" class="block text-[13.5px] font-medium text-foreground">{{ $label }}</label>
                        <select id="{{ $name }}" name="{{ $name }}"
                                @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
                                class="mt-1.5 block h-10 w-full rounded-lg border border-border bg-surface px-3 text-[14.5px] text-foreground outline-none focus-visible:border-sage focus-visible:ring-2 focus-visible:ring-sage/30">
                            <option value="">Choose a {{ $label }}</option>
                            @foreach($options as $option)
                                <option value="{{ $option->id }}" @selected((string) old($name) === (string) $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error($name)
                            <p id="{{ $name }}-error" class="mt-1.5 text-[13px] text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-auth-field name="start_date" label="Start date" type="date"/>
                    <x-auth-field name="end_date" label="End date" type="date"/>
                </div>
                <x-auth-field name="vendor_amount" label="Vendor amount (USD)" inputmode="decimal" placeholder="1234.56"/>
                <p class="text-[13px] text-muted-foreground">The Margin rate is {{ \App\Support\MarginRate::display($marginRate) }}%. Margin and Consultant payout are worked out from it. <a href="{{ route('workbook.margin-rate.edit') }}" class="font-medium text-sage hover:underline">Change the default</a></p>
                <x-button type="submit">Add entry</x-button>
            </form>
        @endif
    </div>
@endsection
