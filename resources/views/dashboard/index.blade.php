@extends('layout.admin')

@section('title', 'Dashboard')

@section('lede', 'Signed in as '.auth()->user()->name.'.')

@section('admin-content')
    <div class="max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
        @if(auth()->user()->is_platform_admin)
            <p class="text-[14.5px] text-foreground">You're a Platform Admin.</p>
            <ul class="mt-3 space-y-1 text-[14.5px]">
                <li><a href="{{ route('admin.signups.index') }}" class="font-medium text-sage hover:underline">Pending Signups</a></li>
                <li><a href="{{ route('admin.users.index') }}" class="font-medium text-sage hover:underline">Users</a></li>
                <li><a href="{{ route('admin.roles.index') }}" class="font-medium text-sage hover:underline">Roles</a></li>
                <li><a href="{{ route('admin.permissions.index') }}" class="font-medium text-sage hover:underline">Permissions</a></li>
                <li><a href="{{ route('admin.activity.index') }}" class="font-medium text-sage hover:underline">Activity log</a></li>
                <li><a href="{{ route('workbook.entries.index') }}" class="font-medium text-sage hover:underline">Workbook</a></li>
                <li><a href="{{ route('workbook.mine') }}" class="font-medium text-sage hover:underline">My Workbook</a></li>
                <li><a href="{{ route('workbook.vendors.index') }}" class="font-medium text-sage hover:underline">Vendors</a></li>
                <li><a href="{{ route('workbook.margin-rate.edit') }}" class="font-medium text-sage hover:underline">Margin rate</a></li>
            </ul>
        @elseif(auth()->user()->canAny(['workbook.manage', 'workbook.delete', 'workbook.view_own']))
            {{-- Workbook tools, one link per Permission held. Add later Workbook pages here. --}}
            <ul class="space-y-1 text-[14.5px]">
                @canany(['workbook.manage', 'workbook.delete'])
                    <li><a href="{{ route('workbook.entries.index') }}" class="font-medium text-sage hover:underline">Workbook</a></li>
                @endcanany
                @can('workbook.manage')
                    <li><a href="{{ route('workbook.vendors.index') }}" class="font-medium text-sage hover:underline">Vendors</a></li>
                @endcan
                @can('workbook.view_own')
                    <li><a href="{{ route('workbook.mine') }}" class="font-medium text-sage hover:underline">My Workbook</a></li>
                @endcan
            </ul>
        @else
            <p class="text-[14.5px] text-foreground">No tools are assigned to you yet. A Platform Admin assigns them when you need them.</p>
        @endif
        <div class="mt-6 flex items-center gap-3">
            <x-button :href="route('profile')" variant="outline">Profile</x-button>
            <x-logout-button/>
        </div>
    </div>
@endsection
