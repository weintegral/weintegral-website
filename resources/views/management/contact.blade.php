@extends('layout.main')

@section('title', 'Contact')
@section('description', 'Tell WeIntegral about the process or project you want to automate or build. We will reply to set up a call.')

@section('content')
    <x-page-header
        title="Tell us what's slowing your team down."
        lede="Describe a process you'd like to automate or a product you need built. We'll reply to set up a short call, and there's no obligation."
        :crumbs="['Contact' => null]"
    />

    <section class="py-16 sm:py-20">
        <div class="container-site grid gap-12 lg:grid-cols-12 lg:gap-10">
            <div class="lg:col-span-7">
                <x-island name="ContactForm" class="h-full" :props="[
                    'action' => route('createCustomerRequest'),
                    'email' => $email,
                    'topics' => ['AI agent or workflow', 'App development', 'Testing, support or DevOps', 'IT staffing', 'Something else'],
                ]">
                    <div class="rounded-2xl border border-border bg-surface p-8 text-[15px] text-muted-foreground">
                        The contact form needs JavaScript. You can also email us at <a class="text-sage underline" href="mailto:{{ $email }}">{{ $email }}</a>.
                    </div>
                </x-island>
            </div>

            <aside class="lg:col-span-5">
                <h2 class="font-display text-[1.375rem] leading-none">What happens next</h2>
                <ol class="mt-5 space-y-5">
                    @foreach([
                        ['We read your note', 'and reply by email to find a time that suits you.'],
                        ['A short call', 'to understand the process, the tools involved and what good looks like.'],
                        ['A written recommendation', 'with scope and estimate if it makes sense to go further.'],
                    ] as [$title, $text])
                        <li class="flex gap-4">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full border border-sage/30 bg-sage-tint font-display text-[14px] text-sage">{{ $loop->iteration }}</span>
                            <p class="text-[15px] text-muted-foreground"><strong class="font-medium text-foreground">{{ $title }}</strong> {{ $text }}</p>
                        </li>
                    @endforeach
                </ol>

                <dl class="mt-10 divide-y divide-border overflow-hidden rounded-2xl border border-border bg-surface text-[15px]">
                    <div class="flex gap-4 p-5">
                        <x-icon name="mail" class="mt-1 size-4 text-sage"/>
                        <div><dt class="text-[13px] font-medium text-muted-foreground">Email us</dt><dd class="mt-0.5"><a class="text-foreground hover:text-sage" href="mailto:{{ $email }}">{{ $email }}</a></dd></div>
                    </div>
                    <div class="flex gap-4 p-5">
                        <x-icon name="phone" class="mt-1 size-4 text-sage"/>
                        <div><dt class="text-[13px] font-medium text-muted-foreground">Call us</dt><dd class="tabular mt-0.5"><a class="text-foreground hover:text-sage" href="tel:{{ preg_replace('/[^+\d]/', '', $phone) }}">{{ $phone }}</a></dd></div>
                    </div>
                    <div class="flex gap-4 p-5">
                        <x-icon name="building-2" class="mt-1 size-4 text-sage"/>
                        <div><dt class="text-[13px] font-medium text-muted-foreground">Corporate Address</dt><dd class="mt-0.5 text-foreground">{!! $address !!}</dd></div>
                    </div>
                    <div class="flex gap-4 p-5">
                        <x-icon name="map-pin" class="mt-1 size-4 text-sage"/>
                        <div><dt class="text-[13px] font-medium text-muted-foreground">Executive Office</dt><dd class="mt-0.5 text-foreground">{!! $executiveOfficeAddress !!}</dd></div>
                    </div>
                </dl>
            </aside>
        </div>
    </section>
@endsection
