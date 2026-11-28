@extends('layout.main')

@section('title', 'Industries')
@section('description', 'How AI agents and custom software help insurance, ecommerce and financial services businesses.')

@section('content')
    <x-page-header
        title="Built for document-heavy, customer-facing businesses."
        lede="Any business with repetitive reading, checking and routing can benefit from an AI agent. These are the industries we focus on, and the kind of work we automate in each."
        :crumbs="['Industries' => null]"
    />

    <section class="py-16 sm:py-20">
        <div class="container-site">
            <ul class="border-t border-border">
                @foreach($site->industries() as $industry)
                    <li class="grid gap-6 border-b border-border py-12 lg:grid-cols-12 lg:gap-8">
                        <div class="lg:col-span-5">
                            <span class="grid size-10 place-items-center rounded-lg bg-sage-tint text-sage"><x-icon :name="$industry['icon']" class="size-5"/></span>
                            <h2 class="mt-5 text-section">{{ $industry['name'] }}</h2>
                            <p class="mt-3 max-w-[42ch] text-muted-foreground">{{ $industry['text'] }}</p>
                        </div>
                        <div class="lg:col-span-7 lg:pt-14">
                            <p class="text-[13px] font-semibold text-foreground">Agents and workflows we'd typically start with</p>
                            <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                                @foreach($industry['examples'] as $example)
                                    <li class="flex gap-3 rounded-lg border border-border bg-surface px-4 py-3.5 text-[15px] text-foreground">
                                        <x-icon name="check" class="mt-1 size-4 text-sage" stroke="2.25"/>{{ $example }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="mt-10 max-w-[60ch] text-muted-foreground">
                Not on the list? The same patterns apply to logistics, professional services, healthcare administration and more.
                <a href="/contact" class="font-medium text-sage underline decoration-sage/40 underline-offset-4 hover:decoration-sage">Tell us about your process.</a>
            </p>
        </div>
    </section>

    <x-cta-band/>
@endsection
