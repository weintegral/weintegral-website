@extends('layout.main')

@section('title', 'Two-factor code')

@section('content')
    <x-auth-card title="Two-factor code" lede="Enter the code from your authenticator app, or one of your recovery codes.">
        <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4">
            @csrf
            <x-auth-field name="code" label="Authentication code" inputmode="numeric" autocomplete="one-time-code" autofocus/>
            <x-auth-field name="recovery_code" label="Or a recovery code" autocomplete="off"/>
            <x-button type="submit" class="w-full">Continue</x-button>
        </form>
    </x-auth-card>
@endsection
