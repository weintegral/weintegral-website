@extends('layout.main')

@section('title', 'Job groups')

@section('content')
    <x-page-header title="Job groups" lede="Mailing groups the recruiting team uses to share openings, by technology." :crumbs="['Resources' => '/resources', 'Job groups' => null]"/>

    <section class="py-12 sm:py-16">
        <div class="container-site">
            <x-data-table
                noun="groups"
                search-label="Search groups or technologies"
                :columns="[
                    ['key' => 'name', 'label' => 'Name', 'type' => 'strong', 'width' => '25%'],
                    ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'width' => '25%'],
                    ['key' => 'tech', 'label' => 'Technologies', 'type' => 'tags', 'width' => '50%'],
                ]"
                :rows="collect($jobGroups)->map(fn ($g) => ['name' => $g['name'], 'email' => $g['email'], 'tech' => $g['tech']])->all()"
            />
        </div>
    </section>
@endsection
