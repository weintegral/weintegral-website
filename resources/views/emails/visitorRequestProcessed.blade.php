@extends('emails.layout')

@section('title', 'New contact form request')
@section('preheader', $name.' sent a request: '.$subjectOfEmail)

@section('content')
    <p style="margin:0 0 6px;font-size:12px;font-weight:600;color:#487265;">New contact form request</p>
    <h1 style="margin:0 0 20px;font-family:Georgia,'Times New Roman',serif;font-weight:500;font-size:24px;line-height:1.25;letter-spacing:-0.4px;color:#292c33;">
        {{ $name }} wants to talk about {{ \Illuminate\Support\Str::lower($subjectOfEmail) }}
    </h1>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e4e0dd;">
        @foreach(['Name' => $name, 'Email' => $email, 'Topic' => $subjectOfEmail] as $label => $value)
            <tr>
                <td style="padding:10px 0;border-bottom:1px solid #e4e0dd;width:90px;font-size:13px;color:#67615b;vertical-align:top;">{{ $label }}</td>
                <td style="padding:10px 0;border-bottom:1px solid #e4e0dd;color:#292c33;">
                    @if($label === 'Email')
                        <a href="mailto:{{ $email }}" style="color:#487265;">{{ $email }}</a>
                    @else
                        {{ $value }}
                    @endif
                </td>
            </tr>
        @endforeach
    </table>

    <p style="margin:20px 0 6px;font-size:13px;color:#67615b;">Message</p>
    <p style="margin:0;white-space:pre-line;color:#292c33;">{{ $messageOfEmail }}</p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:28px;">
        <tr>
            <td style="border-radius:8px;background:#487265;">
                <a href="mailto:{{ $email }}?subject={{ rawurlencode('Re: '.$subjectOfEmail) }}" style="display:inline-block;padding:11px 18px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">Reply to {{ \Illuminate\Support\Str::of($name)->trim()->explode(' ')->first() }}</a>
            </td>
        </tr>
    </table>
    <p style="margin:14px 0 0;font-size:13px;color:#67615b;">Replying to this email also goes straight to {{ $email }}.</p>
@endsection
