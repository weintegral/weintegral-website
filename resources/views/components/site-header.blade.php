@php
    $links = [
        ['label' => 'AI Agents', 'href' => '/ai-agents', 'active' => request()->is('ai-agents')],
        ['label' => 'Services', 'href' => '/services', 'active' => request()->is('services', 'app-development', 'app-support', 'testing', 'devops', 'staffing')],
        ['label' => 'Industries', 'href' => '/industries', 'active' => request()->is('industries')],
        ['label' => 'About', 'href' => '/about', 'active' => request()->is('about', 'team')],
        ['label' => 'Contact', 'href' => '/contact', 'active' => request()->is('contact')],
    ];
@endphp
<a href="#main" class="sr-only z-[60] rounded-lg bg-sage px-4 py-2 text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>

@unless(request()->is('ai-agents'))
    <div class="bg-sage text-on-sage">
        <div class="container-site flex min-h-9 items-center justify-center gap-2.5 py-1.5 text-center text-[13px]">
            <span class="hidden rounded-sm bg-white px-1.5 py-0.5 text-[11px] font-semibold tracking-[0.03em] text-sage uppercase sm:inline">New</span>
            <span>We now design and build AI agents and workflows for small businesses.</span>
            <a href="/ai-agents" class="inline-flex items-center gap-1 font-medium text-white underline decoration-white/40 underline-offset-[3px] hover:decoration-white">See how<x-icon name="arrow-right" class="size-3.5"/></a>
        </div>
    </div>
@endunless

<header data-site-header class="group/header sticky top-0 z-40 border-b border-border bg-page/85 backdrop-blur-md backdrop-saturate-150 transition-shadow duration-200 data-[scrolled]:shadow-[0_1px_0_var(--da-border),0_8px_24px_-16px_rgba(41,44,51,0.18)]">
    <div class="container-site flex h-16 items-center justify-between gap-6">
        <x-logo class="font-medium"/>

        <nav aria-label="Main" class="hidden lg:block">
            <ul class="flex items-center gap-1">
                @foreach($links as $link)
                    <li>
                        <a href="{{ $link['href'] }}" @if($link['active']) aria-current="page" @endif
                           class="rounded-md px-3 py-2 text-[13.5px] font-medium tracking-[-0.01em] transition-colors duration-150 {{ $link['active'] ? 'bg-border text-foreground' : 'text-ink hover:bg-warm-hover hover:text-foreground' }}">
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            <div class="hidden sm:block"><x-button href="/contact" size="md">Book a discovery call</x-button></div>
            <x-island name="MobileNav" class="lg:hidden" :props="['links' => $links, 'cta' => ['label' => 'Book a discovery call', 'href' => '/contact'], 'email' => $siteEmail, 'phone' => $sitePhone]">
                <a href="#site-footer" class="grid size-9 place-items-center rounded-lg text-sm text-ink hover:bg-warm-hover" aria-label="Site links">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </a>
            </x-island>
        </div>
    </div>
</header>
