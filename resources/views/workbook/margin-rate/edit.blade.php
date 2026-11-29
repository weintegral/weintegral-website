@extends('layout.admin')

@section('title', 'Margin rate')
@section('lede', 'The share of each Vendor amount WeIntegral keeps. New Workbook entries take this rate; existing entries keep their own.')

@section('admin-content')
    <div class="max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <form method="POST" action="{{ route('workbook.margin-rate.update') }}" class="space-y-5">
            @csrf
            @method('PUT')
            <x-auth-field name="margin_rate" label="Default Margin rate (%)" inputmode="decimal" :value="\App\Support\MarginRate::display($marginRate)"/>
            <x-button type="submit">Save rate</x-button>
        </form>
    </div>

    <p class="mt-6"><a href="{{ route('workbook.entries.index') }}" class="text-[14px] font-medium text-sage hover:underline">Back to the Workbook</a></p>
@endsection
