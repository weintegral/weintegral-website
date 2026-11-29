@extends('layout.admin')

@section('title', 'Vendors')
@section('lede', 'A Vendor is a company that pays WeIntegral for a Consultant\'s work. Each Vendor appears once, so Workbook entries never carry two spellings of the same name.')

@section('admin-content')
    @if($vendors->isEmpty())
        <p class="rounded-2xl border border-border bg-surface px-5 py-8 text-center text-[14.5px] text-muted-foreground">There are no Vendors yet.</p>
    @else
        <div class="overflow-x-auto rounded-2xl border border-border bg-surface">
            <table class="w-full text-left text-[14px]">
                <thead class="border-b border-border bg-soft text-[13px] text-muted-foreground">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Name</th>
                        <th scope="col" class="px-5 py-3 font-medium"><span class="sr-only">Rename</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vendors as $vendor)
                        <tr class="border-b border-border last:border-0">
                            <td class="px-5 py-4 font-medium text-foreground">{{ $vendor->name }}</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('workbook.vendors.show', $vendor) }}" class="font-medium text-sage hover:underline">Rename<span class="sr-only"> {{ $vendor->name }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="mt-14 max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <h2 class="font-sans text-[18px] font-semibold text-foreground">New Vendor</h2>
        <form method="POST" action="{{ route('workbook.vendors.store') }}" class="mt-6 space-y-5">
            @csrf
            <x-auth-field name="name" label="Name"/>
            <x-button type="submit">Add Vendor</x-button>
        </form>
    </div>
@endsection
