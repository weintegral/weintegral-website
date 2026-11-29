{{--
    Dashboard shell for Platform Admin pages and for mixed-audience pages such
    as the Workbook's. Pages @extends('layout.admin'), set @section('title'),
    optionally @section('lede'), and put their body in @section('admin-content').
    Add each new section to $adminNav below, with the check that decides who
    may open it. The sidebar lists only links the signed-in User can open.
--}}
@extends('layout.main')

@php
    $user = auth()->user();
    $isPlatformAdmin = (bool) $user?->is_platform_admin;

    $adminNav = collect([
        '' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'show' => (bool) $user],
        ],
        'Access' => [
            ['label' => 'Pending Signups', 'route' => 'admin.signups.index', 'active' => 'admin.signups.*', 'show' => $isPlatformAdmin],
            ['label' => 'Users', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'show' => $isPlatformAdmin],
            ['label' => 'Roles', 'route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'show' => $isPlatformAdmin],
            ['label' => 'Permissions', 'route' => 'admin.permissions.index', 'active' => 'admin.permissions.*', 'show' => $isPlatformAdmin],
            ['label' => 'Activity log', 'route' => 'admin.activity.index', 'active' => 'admin.activity.*', 'show' => $isPlatformAdmin],
        ],
        'Workbook' => [
            ['label' => 'Workbook', 'route' => 'workbook.entries.index', 'active' => 'workbook.entries.*', 'show' => $user?->canAny(['workbook.manage', 'workbook.delete'])],
            ['label' => 'My Workbook', 'route' => 'workbook.mine', 'active' => 'workbook.mine', 'show' => $user?->can('workbook.view_own')],
            ['label' => 'Vendors', 'route' => 'workbook.vendors.index', 'active' => 'workbook.vendors.*', 'show' => $user?->can('workbook.manage')],
            ['label' => 'Margin rate', 'route' => 'workbook.margin-rate.edit', 'active' => 'workbook.margin-rate.*', 'show' => $isPlatformAdmin],
        ],
        ' ' => [
            ['label' => 'Profile', 'route' => 'profile', 'active' => 'profile', 'show' => (bool) $user],
            ['label' => 'Log out', 'route' => 'logout', 'active' => null, 'show' => (bool) $user, 'post' => true],
        ],
    ])
        ->map(fn (array $items) => array_values(array_filter($items, fn (array $item) => $item['show'])))
        ->filter();
@endphp

@section('content')
    <div class="container-site py-8 sm:py-10 lg:grid lg:grid-cols-[13rem_minmax(0,1fr)] lg:gap-10">
        @if($adminNav->isNotEmpty())
            <aside class="mb-8 lg:mb-0">
                <nav aria-label="Admin sections" class="lg:sticky lg:top-24">
                    <div class="space-y-4 lg:space-y-6">
                        @foreach($adminNav as $group => $items)
                            <div>
                                @if(trim($group) !== '')
                                    <p class="mb-2 px-3 text-[11.5px] font-semibold tracking-[0.06em] text-muted-foreground uppercase">{{ $group }}</p>
                                @endif
                                <ul class="flex flex-wrap gap-1 lg:flex-col">
                                    @foreach($items as $item)
                                        @php($current = $item['active'] && request()->routeIs($item['active']))
                                        <li>
                                            @if($item['post'] ?? false)
                                                <form method="POST" action="{{ route($item['route']) }}">
                                                    @csrf
                                                    <button type="submit" class="block w-full rounded-lg px-3 py-1.5 text-left text-[13.5px] font-medium whitespace-nowrap text-foreground hover:bg-warm-hover">{{ $item['label'] }}</button>
                                                </form>
                                            @else
                                            <a href="{{ route($item['route']) }}"
                                               @if($current) aria-current="page" @endif
                                               class="block rounded-lg px-3 py-1.5 text-[13.5px] font-medium whitespace-nowrap {{ $current ? 'bg-sage text-white' : 'text-foreground hover:bg-warm-hover' }}">
                                                {{ $item['label'] }}
                                            </a>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </nav>
            </aside>
        @endif

        <div class="min-w-0 {{ $adminNav->isEmpty() ? 'lg:col-span-2' : '' }}">
            @unless(request()->routeIs('dashboard'))
                <nav aria-label="Breadcrumb" class="mb-4">
                    <ol class="flex flex-wrap items-center gap-1.5 text-[13px] text-muted-foreground">
                        <li><a href="{{ route('dashboard') }}" class="hover:text-sage">Dashboard</a></li>
                        <li aria-hidden="true" class="text-warm-border">/</li>
                        <li><span aria-current="page" class="text-foreground">@yield('title')</span></li>
                    </ol>
                </nav>
            @endunless
            <h1 class="text-title">@yield('title')</h1>
            @hasSection('lede')
                <p class="mt-3 max-w-[60ch] text-lede">@yield('lede')</p>
            @endif

            <div class="mt-8 border-t border-border pt-8">
                @if(session('status'))
                    <p role="status" class="mb-6 rounded-lg border border-border bg-muted px-4 py-3 text-[14px] text-foreground">{{ session('status') }}</p>
                @endif
                @if($errors->any())
                    <p role="alert" class="mb-6 rounded-lg border border-border bg-muted px-4 py-3 text-[14px] text-foreground">{{ $errors->first() }}</p>
                @endif

                @yield('admin-content')
            </div>
        </div>
    </div>
@endsection
