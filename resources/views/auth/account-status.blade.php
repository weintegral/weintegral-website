@extends('layout.main')

@section('title', $awaitingApproval ? 'Awaiting approval' : 'Account not active')

@section('content')
    @if($awaitingApproval)
        <x-auth-card title="Your Signup is awaiting approval" lede="Thanks for verifying your email. A Platform Admin reviews every Signup, and we'll email you once yours is approved.">
            <x-logout-button/>
        </x-auth-card>
    @else
        <x-auth-card title="Your account is not active" lede="This account can't reach WeIntegral's internal tools. If you think this is a mistake, contact WeIntegral.">
            <x-logout-button/>
        </x-auth-card>
    @endif
@endsection
