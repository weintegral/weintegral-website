@extends('layout.main')

@section('title', 'Reset your password')

@section('content')
    <x-auth-card title="Reset your password" lede="Enter your email and we'll send you a link to choose a new password.">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-auth-field name="email" label="Email" type="email" autocomplete="email" required autofocus/>
            <x-button type="submit" class="w-full">Email me a reset link</x-button>
        </form>
        <p class="mt-6 text-[14px] text-muted-foreground"><a class="text-sage hover:underline" href="{{ route('login') }}">Back to log in</a></p>
    </x-auth-card>
@endsection
