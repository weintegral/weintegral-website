@extends('emails.layout')

@section('title', 'We received your message')
@section('preheader', 'Thanks for getting in touch. We will reply to this address to set up a call.')

@section('content')
    <h1 style="margin:0 0 12px;font-family:Georgia,'Times New Roman',serif;font-weight:500;font-size:24px;line-height:1.25;letter-spacing:-0.4px;color:#292c33;">
        Thanks, {{ \Illuminate\Support\Str::of($name)->trim()->explode(' ')->first() }}. We've got your message.
    </h1>
    <p style="margin:0 0 20px;">
        Someone from our team will read it and reply to this email address to set up a short call about what you're working on.
    </p>

    @if(filled($subjectOfEmail) || filled($messageOfEmail))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fafaf8;border:1px solid #e4e0dd;border-radius:8px;">
            <tr>
                <td style="padding:16px 18px;">
                    <p style="margin:0 0 4px;font-size:12px;font-weight:600;color:#67615b;">What you sent us</p>
                    @if(filled($subjectOfEmail))
                        <p style="margin:0 0 6px;font-weight:600;color:#292c33;">{{ $subjectOfEmail }}</p>
                    @endif
                    @if(filled($messageOfEmail))
                        <p style="margin:0;white-space:pre-line;">{{ $messageOfEmail }}</p>
                    @endif
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:20px 0 0;">
        Want to add something? Just reply to this email.
    </p>
    <p style="margin:20px 0 0;color:#292c33;">The WeIntegral team</p>
@endsection
