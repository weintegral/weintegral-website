@extends('layout.main')

@section('title', 'Job portals')

@section('content')
    <x-page-header title="Job portals" lede="Job boards the recruiting team posts to and sources from." :crumbs="['Resources' => '/resources', 'Job portals' => null]"/>

    <section class="py-12 sm:py-16">
        <div class="container-site">
            <x-data-table
                noun="portals"
                search-label="Search job portals"
                :columns="[
                    ['key' => 'name', 'label' => 'Name', 'type' => 'strong'],
                    ['key' => 'url', 'label' => 'Website', 'type' => 'link'],
                ]"
                :rows="collect($jobPortals)->map(fn ($p) => ['name' => $p['name'], 'url' => $p['url']])->all()"
            />
        </div>
    </section>
@endsection
