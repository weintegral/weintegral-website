{{--
    Dashboard shell for Platform Admin pages and for mixed-audience pages such
    as the Workbook's. Pages @extends('layout.admin'), set @section('title'),
    optionally @section('lede'), and put their body in @section('admin-content').
    Add each new admin section to $adminNav below. The section nav shows to
    Platform Admins only, so other Users never see links they can't open.
--}}
@extends('layout.main')

@php
    $adminNav = ! auth()->user()?->is_platform_admin ? [] : [
        ['label' => 'Pending Signups', 'route' => 'admin.signups.index', 'active' => 'admin.signups.*'],
        ['label' => 'Users', 'route' => 'admin.users.index', 'active' => 'admin.users.*'],
        ['label' => 'Roles', 'route' => 'admin.roles.index', 'active' => 'admin.roles.*'],
        ['label' => 'Permissions', 'route' => 'admin.permissions.index', 'active' => 'admin.permissions.*'],
        ['label' => 'Activity log', 'route' => 'admin.activity.index', 'active' => 'admin.activity.*'],
        ['label' => 'Workbook', 'route' => 'workbook.entries.index', 'active' => 'workbook.entries.*'],
        ['label' => 'Vendors', 'route' => 'workbook.vendors.index', 'active' => 'workbook.vendors.*'],
        ['label' => 'Margin rate', 'route' => 'workbook.margin-rate.edit', 'active' => 'workbook.margin-rate.*'],
    ];
@endphp

@section('content')
    <section class="border-b border-border">
        <div class="container-site pt-10 pb-8 sm:pt-14">
            <nav aria-label="Breadcrumb">
                <ol class="flex flex-wrap items-center gap-1.5 text-[13px] text-muted-foreground">
                    <li><a href="{{ route('dashboard') }}" class="hover:text-sage">Dashboard</a></li>
                    <li aria-hidden="true" class="text-warm-border">/</li>
                    <li><span aria-current="page" class="text-foreground">@yield('title')</span></li>
                </ol>
            </nav>
            <h1 class="mt-4 text-title">@yield('title')</h1>
            @hasSection('lede')
                <p class="mt-3 max-w-[60ch] text-lede">@yield('lede')</p>
            @endif

            @if($adminNav)
                <nav aria-label="Admin sections" class="mt-8 flex flex-wrap gap-2">
                    @foreach($adminNav as $item)
                        @php($current = request()->routeIs($item['active']))
                        <a href="{{ route($item['route']) }}"
                           @if($current) aria-current="page" @endif
                           class="rounded-lg px-3 py-1.5 text-[13.5px] font-medium {{ $current ? 'bg-sage text-white' : 'border border-border bg-surface text-foreground hover:bg-warm-hover' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>

    <section class="py-10 sm:py-14">
        <div class="container-site">
            @if(session('status'))
                <p role="status" class="mb-6 rounded-lg border border-border bg-muted px-4 py-3 text-[14px] text-foreground">{{ session('status') }}</p>
            @endif
            @if($errors->any())
                <p role="alert" class="mb-6 rounded-lg border border-border bg-muted px-4 py-3 text-[14px] text-foreground">{{ $errors->first() }}</p>
            @endif

            @yield('admin-content')
        </div>
    </section>
@endsection
