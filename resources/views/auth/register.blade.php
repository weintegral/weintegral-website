@extends('layout.main')

@section('title', 'Sign up')

@section('content')
    <x-auth-card title="Sign up" lede="Request access to WeIntegral's internal tools. A Platform Admin reviews every Signup.">
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <x-auth-field name="name" label="Name" autocomplete="name" required autofocus/>
            <x-auth-field name="email" label="Email" type="email" autocomplete="email" required/>
            <x-auth-field name="password" label="Password" type="password" autocomplete="new-password" required/>
            <x-auth-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required/>
            <x-button type="submit" class="w-full">Sign up</x-button>
        </form>
        <p class="mt-6 text-[14px] text-muted-foreground">Already have an account? <a class="text-sage hover:underline" href="{{ route('login') }}">Log in</a></p>
    </x-auth-card>
@endsection
