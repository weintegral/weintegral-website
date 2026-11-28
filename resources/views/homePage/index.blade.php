@extends('layout.main')

@section('title', '')
@section('description', 'WeIntegral builds AI agents, AI workflows and custom software for small and mid-sized businesses. One team from first prototype to production support.')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-border">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[linear-gradient(var(--da-border)_1px,transparent_1px),linear-gradient(90deg,var(--da-border)_1px,transparent_1px)] bg-[size:48px_48px] opacity-60 [mask-image:radial-gradient(ellipse_70%_60%_at_75%_40%,#000_10%,transparent_75%)]"></div>
        <div class="container-site relative grid items-center gap-12 pt-14 pb-16 sm:pt-20 sm:pb-24 lg:grid-cols-12 lg:gap-10">
            <div class="lg:col-span-6">
                <h1 class="text-display max-w-[14ch]">
                    Software and AI agents that take the busywork off your team.
                </h1>
                <p class="text-lede mt-6 max-w-[48ch]">
                    WeIntegral designs, builds and runs AI workflows, AI agents and custom applications for small and mid-sized businesses.
                    Bring us the process that eats your week. We automate it, connect it to the tools you already use, and keep it running.
                </p>
                <div class="mt-9 flex flex-wrap items-center gap-3">
                    <x-button href="/contact" size="lg" icon="arrow-right">Book a discovery call</x-button>
                    <x-button href="#use-cases" variant="outline" size="lg">See what an agent can do</x-button>
                </div>
                <p class="mt-6 flex items-center gap-2 text-[13.5px] text-muted-foreground">
                    <x-icon name="circle-check" class="size-4 text-sage"/>
                    No in-house engineers needed. We handle the technical side end to end.
                </p>
            </div>

            <div class="lg:col-span-6 lg:pl-6">
                <x-island name="Pipeline" class="min-h-[29rem]">
                    <div class="rounded-2xl border border-border bg-surface p-6 shadow-lift">
                        <p class="text-[13px] font-medium text-foreground">Invoice intake agent <span class="text-muted-foreground">· illustrative example</span></p>
                        <ol class="mt-5 space-y-3 text-[14px] text-ink">
                            <li>Invoice arrives by email</li>
                            <li>AI agent reads it and checks it against the purchase order</li>
                            <li>Matching lines are entered in accounting</li>
                            <li>A price mismatch is sent to you to approve</li>
                            <li>The PDF is filed to the shared drive</li>
                        </ol>
                    </div>
                </x-island>
            </div>
        </div>
    </section>

    {{-- Integrations strip --}}
    <section aria-labelledby="integrations-title" class="border-b border-border bg-surface">
        <div class="container-site py-10">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-6">
                <h2 id="integrations-title" class="font-display text-[1.375rem] leading-snug tracking-[-0.01em]">Connects to the tools you already run</h2>
                <p class="text-[14px] text-muted-foreground">No new software for your team to learn.</p>
            </div>
            <ul class="mt-6 grid grid-cols-1 gap-px overflow-hidden rounded-xl border border-border bg-border min-[440px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
                @foreach([
                    ['mail', 'Email', 'Gmail, Outlook'],
                    ['sheet', 'Spreadsheets', 'Sheets, Excel'],
                    ['receipt-text', 'Accounting', 'QuickBooks, Xero'],
                    ['users-round', 'CRM', 'Salesforce, HubSpot'],
                    ['message-square', 'Chat', 'Slack, Teams'],
                    ['database', 'Your data', 'Databases, APIs'],
                ] as [$icon, $label, $tools])
                    <li class="flex items-center gap-3 bg-surface px-4 py-4">
                        <span class="grid size-8 shrink-0 place-items-center rounded-md bg-sage-tint text-sage"><x-icon :name="$icon" class="size-4"/></span>
                        <span class="min-w-0 leading-tight">
                            <span class="block text-[13.5px] font-medium text-foreground">{{ $label }}</span>
                            <span class="block whitespace-nowrap text-[12.5px] text-muted-foreground">{{ $tools }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- AI use cases --}}
    <section id="use-cases" class="py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="Where an AI agent earns its keep">
                <p>
                    An <strong>AI workflow</strong> follows a fixed set of steps, with a language model handling the parts that need judgment: reading, sorting, summarising, drafting.
                    An <strong>AI agent</strong> goes further. It decides which steps to take, uses your tools to take them, and hands off to a person when it isn't sure.
                </p>
                <p>Pick an example to see how the work changes.</p>
            </x-section-head>
            <div class="mt-12">
                <x-use-cases/>
            </div>
        </div>
    </section>

    {{-- Services --}}
    <section id="services" class="border-y border-border bg-surface py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="One team from first prototype to production support">
                <p>
                    AI is rarely the whole job. An agent needs an application around it, clean data to work with, tests that catch regressions,
                    and someone on call when your business changes. We handle all of it, so you deal with one accountable team.
                </p>
            </x-section-head>
            <div class="mt-12">
                <x-service-list/>
            </div>
        </div>
    </section>

    {{-- Process --}}
    <section id="process" class="py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="How an engagement runs">
                <p>Four stages, each with a clear decision point, so you never commit to more than you've seen working.</p>
            </x-section-head>
            <div class="mt-12">
                <x-process/>
            </div>
        </div>
    </section>

    {{-- Guardrails --}}
    <section id="approach" class="border-y border-border bg-surface py-20 sm:py-28">
        <div class="container-site">
            <x-section-head title="Guardrails come standard">
                <p>An agent that does the wrong thing quickly is worse than no agent at all. Every system we ship is built around four commitments.</p>
            </x-section-head>
            <div class="mt-14">
                <x-guardrails/>
            </div>
        </div>
    </section>

    {{--
        Proof slot. Case studies, client logos and results go here once real
        ones are supplied (PRODUCT.md, "Evidence on Hand"). Never add invented
        names, numbers or quotes.
    --}}

    {{-- FAQ --}}
    <section id="faq" class="py-20 sm:py-28">
        <div class="container-site grid gap-10 lg:grid-cols-12 lg:gap-8">
            <div class="lg:col-span-5">
                <h2 class="text-section max-w-[14ch]">Questions owners ask us</h2>
                <p class="mt-4 max-w-[36ch] text-muted-foreground">
                    Something else on your mind? <a class="text-sage underline decoration-sage/40 underline-offset-4 hover:decoration-sage" href="/contact">Ask us directly.</a>
                </p>
            </div>
            <div class="lg:col-span-7">
                <x-faq :items="$site->faqs()"/>
            </div>
        </div>
    </section>

    <x-cta-band/>
@endsection
