@extends('layout.admin')

@section('title', $vendor->name)
@section('lede', 'Renaming a Vendor changes its name everywhere it appears.')

@section('admin-content')
    <div class="max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <form method="POST" action="{{ route('workbook.vendors.update', $vendor) }}" class="space-y-5">
            @csrf
            @method('PUT')
            <x-auth-field name="name" label="Name" :value="$vendor->name"/>
            <x-button type="submit">Save name</x-button>
        </form>
    </div>

    <p class="mt-6"><a href="{{ route('workbook.vendors.index') }}" class="text-[14px] font-medium text-sage hover:underline">Back to Vendors</a></p>
@endsection
