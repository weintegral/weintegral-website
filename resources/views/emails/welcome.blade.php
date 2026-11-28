@extends('emails.layout')

@section('title', 'Welcome to WeIntegral')

@section('content')
    <h1 style="margin:0 0 12px;font-family:Georgia,'Times New Roman',serif;font-weight:500;font-size:24px;line-height:1.25;letter-spacing:-0.4px;color:#292c33;">
        Welcome, {{ $name }}.
    </h1>
    <p style="margin:0;">Thank you for your interest in WeIntegral. If there's a process you'd like to automate or a product you need built, just reply to this email.</p>
@endsection
