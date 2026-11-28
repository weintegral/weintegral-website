@extends('layout.main')

@php($isMgmt = request()->is('mgmt-resources'))

@section('title', $isMgmt ? 'Management resources' : 'Resources')

@section('content')
    <x-page-header
        :title="$isMgmt ? 'Management resources' : 'Resources'"
        :lede="$isMgmt ? 'Tools and references for running the business.' : 'Tools, directories and references the team uses every day.'"
        :crumbs="[($isMgmt ? 'Management resources' : 'Resources') => null]"
    />

    <section class="py-12 sm:py-16">
        <div class="container-site">
            @if(count($resources))
                <ul class="grid gap-px overflow-hidden rounded-2xl border border-border bg-border sm:grid-cols-2">
                    @foreach($resources as $resource)
                        <li class="bg-surface">
                            <a href="{{ $resource['url'] }}" target="_blank" rel="noopener noreferrer" class="group flex h-full items-start justify-between gap-6 p-6 transition-colors hover:bg-soft sm:p-7">
                                <span>
                                    <span class="block font-display text-[1.25rem] leading-snug text-foreground transition-colors group-hover:text-sage">{{ $resource['title'] }}</span>
                                    <span class="mt-1.5 block text-[14.5px] text-muted-foreground">{{ $resource['brief'] }}</span>
                                </span>
                                <x-icon name="arrow-up-right" class="mt-1 size-5 text-warm-border transition-[color,transform] duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-sage"/>
                                <span class="sr-only">(opens in a new tab)</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="rounded-2xl border border-dashed border-warm-border px-6 py-14 text-center text-muted-foreground">No resources have been added yet.</p>
            @endif
        </div>
    </section>
@endsection
