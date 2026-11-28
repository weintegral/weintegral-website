@extends('layout.main')

@section('title', 'Services')
@section('description', 'AI agents and workflows, application development, quality testing, support, DevOps and IT staffing from one accountable team.')

@section('content')
    <x-page-header
        title="Everything an AI project needs, from one team."
        lede="Agents and automations are the headline. Around them we build the applications, tests, infrastructure and support that keep them working, and we can lend you engineers when you need hands."
        :crumbs="['Services' => null]"
    />

    <section class="py-16 sm:py-20">
        <div class="container-site"><x-service-list/></div>
    </section>

    <section class="border-y border-border bg-surface py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="Technologies we work in">
                <p>We pick the tools that suit your team and budget, and we keep up with AI so you don't have to.</p>
            </x-section-head>
            <dl class="mt-12 grid gap-px overflow-hidden rounded-2xl border border-border bg-border md:grid-cols-3">
                @foreach($site->stack() as $group => $items)
                    <div class="bg-surface p-6 sm:p-7">
                        <dt class="font-display text-[1.25rem] text-foreground">{{ $group }}</dt>
                        <dd class="mt-4 flex flex-wrap gap-2">
                            @foreach($items as $item)
                                <span class="rounded-lg border border-border bg-page px-2.5 py-1 text-[13px] text-ink">{{ $item }}</span>
                            @endforeach
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="How an engagement runs"/>
            <div class="mt-12"><x-process/></div>
        </div>
    </section>

    <x-cta-band/>
@endsection
