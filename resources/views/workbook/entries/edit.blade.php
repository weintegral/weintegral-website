@extends('layout.admin')

@php($split = $entry->split())

@section('title', 'Workbook entry')
@section('lede', $entry->describe())

@section('admin-content')
    <dl class="grid max-w-xl gap-x-6 gap-y-3 text-[14.5px] sm:grid-cols-2">
        @foreach([
            'Consultant' => $entry->consultant->name,
            'Vendor' => $entry->vendor->name,
            'Start date' => $entry->start_date->toDateString(),
            'End date' => $entry->end_date->toDateString(),
            'Vendor amount' => \App\Support\Money::format($split->vendorAmount),
            'Margin' => \App\Support\Money::format($split->margin),
            'Consultant payout' => \App\Support\Money::format($split->consultantPayout),
        ] as $label => $value)
            <div>
                <dt class="text-[13px] text-muted-foreground">{{ $label }}</dt>
                <dd class="font-medium text-foreground">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-10">
        @include('workbook.entries.margin-rate-form')
    </div>

    <p class="mt-6"><a href="{{ route('workbook.entries.index') }}" class="text-[14px] font-medium text-sage hover:underline">Back to the Workbook</a></p>
@endsection
