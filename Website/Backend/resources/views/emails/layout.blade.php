<!DOCTYPE html>
<html lang="{{ $lang ?? 'en' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,Helvetica,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background:#ffffff;border-radius:12px;overflow:hidden;">
                <tr>
                    <td style="background:#0b0b0b;padding:20px 24px;text-align:center;">
                        <div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:0.3px;">
                            {{ config('app.name', 'Hemaiah') }}
                        </div>
                    </td>
                </tr>

                <tr>
                    <td style="padding:24px;">
                        @if(!empty($recipient_name))
                            <p style="margin:0 0 16px 0;font-size:14px;line-height:20px;">
                                Dear {{ $recipient_name }},
                            </p>
                        @endif

                        @yield('content')

                        <p style="margin:20px 0 0 0;font-size:14px;line-height:20px;">
                            Best regards,<br>
                            {{ config('app.name', 'Hemaiah') }}
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="background:#111827;color:#ffffff;text-align:center;padding:14px 24px;font-size:12px;line-height:18px;">
                        © {{ date('Y') }} {{ config('app.name', 'Hemaiah') }}. All rights reserved.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>

