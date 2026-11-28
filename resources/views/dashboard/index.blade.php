@extends('layout.main')

@section('title', 'Dashboard')

@section('content')
    <x-auth-card title="Dashboard" lede="Signed in as {{ auth()->user()->name }}.">
        <p class="text-[14.5px] text-foreground">No tools are assigned to you yet. A Platform Admin assigns them when you need them.</p>
        <div class="mt-6 flex items-center gap-3">
            <x-button :href="route('profile')" variant="outline">Profile</x-button>
            <x-logout-button/>
        </div>
    </x-auth-card>
@endsection
