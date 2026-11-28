@extends('layout.main')

@section('title', 'AI agents & workflows')
@section('description', $service['lede'])

@section('content')
    <section class="relative overflow-hidden border-b border-border">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[linear-gradient(var(--da-border)_1px,transparent_1px),linear-gradient(90deg,var(--da-border)_1px,transparent_1px)] bg-[size:48px_48px] opacity-60 [mask-image:radial-gradient(ellipse_70%_60%_at_75%_40%,#000_10%,transparent_75%)]"></div>
        <div class="container-site relative grid items-center gap-12 pt-12 pb-16 sm:pt-16 sm:pb-24 lg:grid-cols-12 lg:gap-10">
            <div class="lg:col-span-6">
                <nav aria-label="Breadcrumb">
                    <ol class="flex items-center gap-1.5 text-[13px] text-muted-foreground">
                        <li><a href="/" class="hover:text-sage">Home</a></li>
                        <li aria-hidden="true" class="text-warm-border">/</li>
                        <li><a href="/services" class="hover:text-sage">Services</a></li>
                        <li aria-hidden="true" class="text-warm-border">/</li>
                        <li aria-current="page" class="text-foreground">AI agents &amp; workflows</li>
                    </ol>
                </nav>
                <h1 class="text-display mt-6 max-w-[15ch]">{{ $service['title'] }}</h1>
                <p class="text-lede mt-6 max-w-[50ch]">{{ $service['lede'] }}</p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <x-button href="/contact" size="lg" icon="arrow-right">Book a discovery call</x-button>
                    <x-button href="#compare" variant="outline" size="lg">Workflow or agent?</x-button>
                </div>
            </div>
            <div class="lg:col-span-6 lg:pl-6">
                <x-island name="Pipeline" class="min-h-[29rem]">
                    <div class="rounded-2xl border border-border bg-surface p-6 text-[14px] text-ink shadow-lift">
                        Illustrative example: an invoice intake agent reads incoming invoices, checks them against purchase orders, enters matching lines in accounting and sends exceptions to a person to approve.
                    </div>
                </x-island>
            </div>
        </div>
    </section>

    {{-- Workflow vs agent --}}
    <section id="compare" class="py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="Workflow or agent? Usually start with the simpler one.">
                <p>Both use AI models. The difference is who decides the steps. We'll recommend whichever is cheaper and more reliable for your case, and many projects combine the two.</p>
            </x-section-head>

            @php
                $rows = [
                    ['Who decides the steps', 'You do, once, when it is designed', 'The agent, for each request'],
                    ['Best for', 'High-volume work that looks the same each time', 'Varied requests that need a few judgment calls'],
                    ['Predictability', 'Very high: same input, same path', 'High, with approvals and limits on its actions'],
                    ['Running cost', 'Lower per task', 'Higher per task; worth it when requests vary'],
                    ['Example', 'Read every invoice, enter it, file the PDF', 'Answer a customer, look up their order, issue a return label'],
                ];
            @endphp
            <div class="mt-12 overflow-x-auto rounded-2xl border border-border bg-surface">
                <table class="w-full min-w-[40rem] text-left">
                    <thead>
                        <tr class="border-b border-border">
                            <th scope="col" class="w-[24%] px-6 py-5"><span class="sr-only">Aspect</span></th>
                            <th scope="col" class="px-6 py-5">
                                <span class="flex items-center gap-2.5 font-display text-[1.375rem] font-medium text-foreground"><x-icon name="workflow" class="size-5 text-sage"/> AI workflow</span>
                            </th>
                            <th scope="col" class="bg-soft px-6 py-5">
                                <span class="flex items-center gap-2.5 font-display text-[1.375rem] font-medium text-foreground"><x-icon name="bot" class="size-5 text-sage"/> AI agent</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="text-[15px]">
                        @foreach($rows as [$aspect, $workflow, $agent])
                            <tr class="border-b border-border last:border-0">
                                <th scope="row" class="px-6 py-4 align-top text-[13.5px] font-medium text-muted-foreground">{{ $aspect }}</th>
                                <td class="px-6 py-4 align-top text-foreground">{{ $workflow }}</td>
                                <td class="bg-soft px-6 py-4 align-top text-foreground">{{ $agent }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- What we build --}}
    <section class="border-y border-border bg-surface py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="What we build and run for you">
                <p>Everything from the first conversation to keeping the system accurate a year after launch.</p>
            </x-section-head>
            <ol class="mt-12 grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($service['includes'] as [$title, $text])
                    <li class="border-t border-foreground/80 pt-5">
                        <h3 class="font-display text-[1.25rem] leading-snug tracking-[-0.01em]">{{ $title }}</h3>
                        <p class="mt-2 text-[15px] text-muted-foreground">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Use cases --}}
    <section id="use-cases" class="py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="Agents small businesses ask us for most">
                <p>Each example below is a pattern, not a product. We adapt it to your tools, your data and the approvals you want to keep.</p>
            </x-section-head>
            <div class="mt-12"><x-use-cases/></div>
        </div>
    </section>

    {{-- Fit + stack --}}
    <section class="border-y border-border bg-surface py-20 sm:py-28">
        <div class="container-site grid gap-14 lg:grid-cols-2 lg:gap-16">
            <div>
                <h2 class="text-section max-w-[16ch]">You're likely a good fit if…</h2>
                <ul class="mt-8 space-y-4">
                    @foreach($service['fit'] as $line)
                        <li class="flex gap-4 border-b border-border pb-4 text-[17px] text-foreground last:border-0">
                            <span class="mt-1 grid size-6 shrink-0 place-items-center rounded-full bg-sage-tint text-sage"><x-icon name="check" class="size-3.5" stroke="2.5"/></span>
                            {{ $line }}
                        </li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2 class="text-section max-w-[16ch]">What it's built with</h2>
                <dl class="mt-8 space-y-6">
                    @foreach($site->stack() as $group => $items)
                        <div>
                            <dt class="text-[13px] font-semibold text-foreground">{{ $group }}</dt>
                            <dd class="mt-2.5 flex flex-wrap gap-2">
                                @foreach($items as $item)
                                    <span class="rounded-lg border border-border bg-page px-2.5 py-1 text-[13px] text-ink">{{ $item }}</span>
                                @endforeach
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    <section class="py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="Guardrails come standard">
                <p>An agent that does the wrong thing quickly is worse than no agent at all.</p>
            </x-section-head>
            <div class="mt-14"><x-guardrails/></div>
        </div>
    </section>

    <section class="border-y border-border bg-surface py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="How an engagement runs">
                <p>Start with one process. Prove it on your real data. Then decide whether to go further.</p>
            </x-section-head>
            <div class="mt-12"><x-process/></div>
        </div>
    </section>

    <section class="py-20 sm:py-28">
        <div class="container-site grid gap-10 lg:grid-cols-12 lg:gap-8">
            <h2 class="text-section max-w-[14ch] lg:col-span-5">Common questions</h2>
            <div class="lg:col-span-7"><x-faq :items="$site->faqs()"/></div>
        </div>
    </section>

    <x-cta-band title="Pick one process. We'll show you what an agent would do with it."/>
@endsection
