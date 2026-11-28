@extends('layout.main')

@section('title', 'Vendors')

@section('content')
    <x-page-header title="Vendors" lede="Staffing vendors and their job pages, with approval status for the recruiting team." :crumbs="['Resources' => '/resources', 'Vendors' => null]"/>

    <section class="py-12 sm:py-16">
        <div class="container-site">
            <x-data-table
                noun="vendors"
                search-label="Search vendors"
                :columns="[
                    ['key' => 'name', 'label' => 'Name', 'type' => 'strong'],
                    ['key' => 'url', 'label' => 'Job page', 'type' => 'link'],
                    ['key' => 'verified', 'label' => 'Approved vendor', 'type' => 'bool'],
                ]"
                :rows="collect($vendors)->map(fn ($v) => ['name' => $v['name'], 'url' => $v['url'], 'verified' => $v['verified'] === true])->all()"
            />
        </div>
    </section>
@endsection
