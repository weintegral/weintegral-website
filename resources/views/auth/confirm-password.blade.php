@extends('layout.main')

@section('title', 'Confirm your password')

@section('content')
    <x-auth-card title="Confirm your password" lede="This is a sensitive action. Enter your password to continue.">
        <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-4">
            @csrf
            <x-auth-field name="password" label="Password" type="password" autocomplete="current-password" required autofocus/>
            <x-button type="submit" class="w-full">Confirm</x-button>
        </form>
    </x-auth-card>
@endsection
