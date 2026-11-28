@extends('layout.main')

@section('title', 'Verify your email')

@section('content')
    <x-auth-card title="Check your email" lede="We sent a verification link to {{ auth()->user()->email }}. Follow it to finish your Signup.">
        @if(session('status') === 'verification-link-sent')
            <p role="status" class="mb-4 text-[14px] text-foreground">A new verification link is on its way.</p>
        @endif
        <div class="flex flex-wrap gap-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <x-button type="submit">Resend the link</x-button>
            </form>
            <x-logout-button/>
        </div>
    </x-auth-card>
@endsection
