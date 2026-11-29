@extends('layout.main')

@section('title', 'Log in')

@section('content')
    <x-auth-card title="Log in">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-auth-field name="email" label="Email" type="email" autocomplete="email" required autofocus/>
            <x-auth-field name="password" label="Password" type="password" autocomplete="current-password" required/>
            <div class="flex items-center justify-between text-[14px]">
                <label class="inline-flex items-center gap-2 text-foreground">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-border accent-sage">
                    Remember me
                </label>
                <a class="text-sage hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <x-button type="submit" class="w-full">Log in</x-button>
        </form>
        <p class="mt-6 text-[14px] text-muted-foreground">No account yet? <a class="text-sage hover:underline" href="{{ route('register') }}">Sign up</a></p>
    </x-auth-card>
@endsection
