@extends('layout.admin')

@section('title', 'Permissions')
@section('lede', 'Permissions are what Roles grant. A Permission is "in use" when code checks its key, and then it can\'t be deleted.')

@php
    $columns = [
        ['key' => 'key', 'label' => 'Key', 'type' => 'strong'],
        ['key' => 'description', 'label' => 'Description'],
        ['key' => 'in_use', 'label' => 'In use by code'],
        ['key' => 'edit', 'label' => 'Edit', 'type' => 'action', 'text' => 'Edit'],
    ];
@endphp

@section('admin-content')
    @if(count($rows))
        <x-data-table :columns="$columns" :rows="$rows" noun="Permissions" search-label="Search Permissions"/>
    @else
        <p class="rounded-2xl border border-border bg-surface px-5 py-8 text-center text-[14.5px] text-muted-foreground">There are no Permissions yet.</p>
    @endif

    <div class="mt-14 max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <h2 class="font-sans text-[18px] font-semibold text-foreground">New Permission</h2>
        <p class="mt-2 text-[14px] text-muted-foreground">The key is lowercase segments separated by dots, like <code>payroll.edit</code>. It can't be changed later.</p>
        <form method="POST" action="{{ route('admin.permissions.store') }}" class="mt-6 space-y-5">
            @csrf
            <x-auth-field name="key" label="Key"/>
            <x-auth-field name="description" label="Description"/>
            <x-button type="submit">Create Permission</x-button>
        </form>
    </div>
@endsection
