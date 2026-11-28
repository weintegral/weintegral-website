@extends('layout.main')

@section('title', 'Client list')

@section('content')
    <x-page-header title="Client list" lede="Companies the staffing team tracks, with a link to each careers page. Inclusion here does not mean a company is a WeIntegral client." :crumbs="['Resources' => '/resources', 'Client list' => null]"/>

    <section class="py-12 sm:py-16">
        <div class="container-site">
            <x-data-table
                noun="companies"
                search-label="Search companies"
                :columns="[
                    ['key' => 'name', 'label' => 'Name', 'type' => 'strong'],
                    ['key' => 'url', 'label' => 'Careers page', 'type' => 'link'],
                ]"
                :rows="collect($clients)->map(fn ($c) => ['name' => $c['name'], 'url' => $c['url']])->all()"
            />
        </div>
    </section>
@endsection
