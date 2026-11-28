@extends('layout.main')

@section('title', $service['name'])
@section('description', $service['lede'])

@section('content')
    <x-page-header :title="$service['title']" :lede="$service['lede']" :crumbs="['Services' => '/services', $service['name'] => null]">
        <div class="mt-9 flex flex-wrap gap-3">
            <x-button href="/contact" size="lg" icon="arrow-right">Talk to us about {{ \Illuminate\Support\Str::lower($service['name']) }}</x-button>
        </div>
    </x-page-header>

    <section class="py-20 sm:py-24">
        <div class="container-site">
            <x-section-head title="What's included"/>
            <ul class="mt-12 grid gap-px overflow-hidden rounded-2xl border border-border bg-border sm:grid-cols-2 lg:grid-cols-3">
                @foreach($service['includes'] as [$title, $text])
                    <li class="bg-surface p-6 sm:p-7">
                        <h3 class="font-display text-[1.25rem] leading-snug tracking-[-0.01em]">{{ $title }}</h3>
                        <p class="mt-2 text-[15px] text-muted-foreground">{{ $text }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="border-y border-border bg-surface py-20 sm:py-24">
        <div class="container-site grid gap-10 lg:grid-cols-12 lg:gap-8">
            <h2 class="text-section max-w-[16ch] lg:col-span-5">You're likely a good fit if…</h2>
            <ul class="space-y-4 lg:col-span-7">
                @foreach($service['fit'] as $line)
                    <li class="flex gap-4 border-b border-border pb-4 text-[17px] text-foreground last:border-0">
                        <span class="mt-1 grid size-6 shrink-0 place-items-center rounded-full bg-sage-tint text-sage"><x-icon name="check" class="size-3.5" stroke="2.5"/></span>
                        {{ $line }}
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="py-20 sm:py-24">
        <div class="container-site">
            <x-section-head title="How an engagement runs">
                <p>The same four stages whether we're building an agent, an app or a test suite.</p>
            </x-section-head>
            <div class="mt-12"><x-process/></div>
        </div>
    </section>

    <section class="border-t border-border py-20 sm:py-24">
        <div class="container-site">
            <x-section-head title="Other ways we can help"/>
            <div class="mt-10"><x-service-list :except="$service['slug']"/></div>
        </div>
    </section>

    <x-cta-band/>
@endsection
