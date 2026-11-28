@extends('layout.admin')

@section('title', 'Roles')
@section('lede', 'A Role is a named set of Permissions. Users hold Roles and get the Permissions of every Role they hold.')

@php
    $columns = [
        ['key' => 'name', 'label' => 'Name', 'type' => 'strong'],
        ['key' => 'description', 'label' => 'Description'],
        ['key' => 'requires_two_factor', 'label' => '2FA'],
        ['key' => 'members', 'label' => 'Members'],
        ['key' => 'edit', 'label' => 'Edit', 'type' => 'action', 'text' => 'Edit'],
    ];
@endphp

@section('admin-content')
    @if(count($rows))
        <x-data-table :columns="$columns" :rows="$rows" noun="Roles" search-label="Search Roles"/>
    @else
        <p class="rounded-2xl border border-border bg-surface px-5 py-8 text-center text-[14.5px] text-muted-foreground">There are no Roles yet.</p>
    @endif

    <div class="mt-14 max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        <h2 class="font-sans text-[18px] font-semibold text-foreground">New Role</h2>
        <p class="mt-2 text-[14px] text-muted-foreground">Choose its Permissions and whether it requires 2FA after you create it.</p>
        <form method="POST" action="{{ route('admin.roles.store') }}" class="mt-6 space-y-5">
            @csrf
            <x-auth-field name="name" label="Name"/>
            <x-auth-field name="description" label="Description"/>
            <x-button type="submit">Create Role</x-button>
        </form>
    </div>
@endsection
