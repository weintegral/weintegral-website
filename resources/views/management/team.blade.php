@extends('layout.main')

@section('title', 'Team')

@section('content')
    <x-page-header title="The team" lede="Engineers, testers and consultants who build and support software and AI systems for growing businesses." :crumbs="['About' => '/about', 'Team' => null]"/>

    <section class="py-16 sm:py-24">
        <div class="container-site">
            <div class="flex flex-col items-start gap-5 rounded-2xl border border-dashed border-warm-border bg-soft px-6 py-12 sm:flex-row sm:items-center sm:justify-between sm:px-10">
                <div>
                    <h2 class="font-display text-[1.5rem]">Team profiles are on their way.</h2>
                    <p class="mt-2 max-w-[52ch] text-muted-foreground">In the meantime, the quickest way to meet us is a short call about what you're working on.</p>
                </div>
                <x-button href="/contact" icon="arrow-right">Book a call</x-button>
            </div>
        </div>
    </section>
@endsection
