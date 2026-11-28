@extends('layout.main')

@section('title', 'Dashboard')

@section('content')
    <x-auth-card title="Dashboard" lede="Signed in as {{ auth()->user()->name }}.">
        <p class="text-[14.5px] text-foreground">No tools are assigned to you yet. A Platform Admin assigns them when you need them.</p>
        <div class="mt-6"><x-logout-button/></div>
    </x-auth-card>
@endsection
