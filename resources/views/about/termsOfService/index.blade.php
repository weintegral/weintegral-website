@extends('layout.main')

@section('title', 'Terms of service')

@section('content')
    <x-page-header title="Terms of service" lede="These terms are being updated." :crumbs="['Terms of service' => null]"/>

    <section class="py-16 sm:py-20">
        <div class="container-site">
            <div class="prose-site">
                <p>We're revising this page. The current version will be published here shortly.</p>
                <p>Until then, if you have a question about how WeIntegral handles your information or about these terms, email <a href="mailto:{{ $email }}">{{ $email }}</a> and we'll answer it directly.</p>
            </div>
        </div>
    </section>
@endsection
