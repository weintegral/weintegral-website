@extends('layout.main')

@section('title', 'Choose a new password')

@section('content')
    <x-auth-card title="Choose a new password">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-auth-field name="email" label="Email" type="email" autocomplete="email" :value="$request->email" required/>
            <x-auth-field name="password" label="New password" type="password" autocomplete="new-password" required autofocus/>
            <x-auth-field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required/>
            <x-button type="submit" class="w-full">Reset password</x-button>
        </form>
    </x-auth-card>
@endsection
