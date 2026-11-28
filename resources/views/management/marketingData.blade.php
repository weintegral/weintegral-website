@extends('layout.main')

@section('title', 'Submissions')

@section('content')
    <x-page-header title="Submissions" lede="Live chart of marketing form submissions, published from Google Sheets." :crumbs="['Submissions' => null]"/>

    <section class="py-12 sm:py-16">
        <div class="container-site">
            <figure class="overflow-hidden rounded-2xl border border-border bg-surface">
                <div class="overflow-x-auto">
                    <iframe
                        title="Marketing submissions chart"
                        class="block h-[520px] w-full min-w-[600px]"
                        loading="lazy"
                        src="https://docs.google.com/spreadsheets/d/e/2PACX-1vQD--45vQupz7V4wLSps4ZKVrOzFjDO5PQIVxMo9SIhIuiLadq3EuY-vk_x7Vu5RcoCNx_UDFdM7fEk/pubchart?oid=1328419568&amp;format=interactive"
                    ></iframe>
                </div>
                <figcaption class="border-t border-border px-5 py-3 text-[13px] text-muted-foreground">Source: Google Sheets. The chart updates when the sheet does.</figcaption>
            </figure>
        </div>
    </section>
@endsection
