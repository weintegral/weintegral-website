<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'WeIntegral')</title>
</head>
<body style="margin:0;padding:0;background:#f7f6f5;-webkit-font-smoothing:antialiased;">
    <span style="display:none;max-height:0;overflow:hidden;opacity:0;">@yield('preheader')</span>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f6f5;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="padding:0 4px 20px;font-family:Georgia,'Times New Roman',serif;font-size:22px;letter-spacing:-0.3px;color:#292c33;">
                            WeIntegral
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border:1px solid #e4e0dd;border-radius:12px;padding:32px;font-family:Inter,-apple-system,'Segoe UI',Arial,sans-serif;font-size:15px;line-height:1.6;color:#3a3f4b;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 4px 0;font-family:Inter,-apple-system,'Segoe UI',Arial,sans-serif;font-size:12px;line-height:1.6;color:#67615b;">
                            WeIntegral &middot; AI agents, workflows and custom software for growing businesses<br>
                            <a href="{{ config('app.url') }}" style="color:#487265;">{{ preg_replace('#^https?://#', '', config('app.url')) }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
