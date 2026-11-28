<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    @php
        $pageTitle = trim($__env->yieldContent('title'));
        $description = trim($__env->yieldContent('description')) ?: 'WeIntegral builds AI agents, AI workflows and custom software for small and mid-sized businesses, then tests, hosts and supports them.';
    @endphp
    <title>{{ $pageTitle ? $pageTitle.' · WeIntegral' : 'WeIntegral · AI agents and custom software for growing businesses' }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="WeIntegral">
    <meta property="og:title" content="{{ $pageTitle ?: 'WeIntegral' }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">

    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicons/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicons/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('img/favicons/favicon-16x16.png') }}">
    <meta name="theme-color" content="#f7f6f5">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400..600;1,6..72,400..600&display=swap" rel="stylesheet">

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    @stack('head')
</head>
<body class="min-h-dvh">
    <x-site-header/>

    <main id="main" tabindex="-1" class="outline-none">
        @yield('content')
    </main>

    <x-site-footer/>
</body>
</html>
