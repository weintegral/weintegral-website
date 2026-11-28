@extends('layout.admin')

@section('title', 'Pending Signups')
@section('lede', 'People who signed up and verified their email. Approve them to give access, or reject them.')

@php
    $columns = [
        ['key' => 'name', 'label' => 'Name', 'type' => 'strong'],
        ['key' => 'email', 'label' => 'Email', 'type' => 'email'],
        ['key' => 'signed_up', 'label' => 'Signed up'],
        ['key' => 'review', 'label' => 'Review', 'type' => 'action', 'text' => 'Review'],
    ];
@endphp

@section('admin-content')
    @if(count($pending))
        <x-data-table :columns="$columns" :rows="$pending" noun="Pending Signups" search-label="Search Pending Signups"/>
    @else
        <p class="rounded-2xl border border-border bg-surface px-5 py-8 text-center text-[14.5px] text-muted-foreground">No Signups are waiting for approval.</p>
    @endif

    @if(count($rejected))
        <h2 class="mt-14 mb-4 font-sans text-[18px] font-semibold text-foreground">Rejected</h2>
        <p class="mb-4 text-[14px] text-muted-foreground">Rejected a Signup by mistake? Open it to move it back to Pending.</p>
        <x-data-table :columns="$columns" :rows="$rejected" noun="Rejected Signups" search-label="Search Rejected Signups"/>
    @endif
@endsection
