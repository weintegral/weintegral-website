@extends('layout.admin')

@section('title', 'Users')
@section('lede', 'Everyone with an account. Open a User to change their Roles, deactivate or reactivate them, or change Platform Admin.')

@php
    $columns = [
        ['key' => 'name', 'label' => 'Name', 'type' => 'strong'],
        ['key' => 'email', 'label' => 'Email', 'type' => 'email'],
        ['key' => 'state', 'label' => 'State'],
        ['key' => 'platform_admin', 'label' => 'Platform Admin'],
        ['key' => 'open', 'label' => 'Manage', 'type' => 'action', 'text' => 'Manage'],
    ];
@endphp

@section('admin-content')
    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 flex flex-wrap items-end gap-3" role="search">
        <label class="flex flex-col gap-1.5 text-[13px] font-medium text-foreground">
            Name or email
            <input type="search" name="q" value="{{ $search }}" class="h-9 w-64 max-w-full rounded-lg border border-border bg-surface px-3 text-[14px] font-normal">
        </label>
        <label class="flex flex-col gap-1.5 text-[13px] font-medium text-foreground">
            State
            <select name="status" class="h-9 rounded-lg border border-border bg-surface px-3 text-[14px] font-normal">
                <option value="">Any state</option>
                @foreach(\App\Enums\AccountStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($status === $case)>{{ ucfirst($case->value) }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5 text-[13px] font-medium text-foreground">
            Role
            <select name="role" class="h-9 rounded-lg border border-border bg-surface px-3 text-[14px] font-normal">
                <option value="">Any Role</option>
                @foreach($roles as $option)
                    <option value="{{ $option->id }}" @selected($role?->is($option))>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
        <x-button type="submit" variant="outline">Filter</x-button>
    </form>

    @if(count($users))
        <x-data-table :columns="$columns" :rows="$users" noun="Users" search-label="Search Users"/>
    @else
        <p class="rounded-2xl border border-border bg-surface px-5 py-8 text-center text-[14.5px] text-muted-foreground">No Users match.</p>
    @endif
@endsection
