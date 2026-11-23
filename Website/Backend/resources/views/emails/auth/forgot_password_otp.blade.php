@extends('emails.layout', [
    'title' => 'Reset your password',
    'recipient_name' => $user->full_name ?: null,
    'lang' => 'en',
])

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:26px;">Reset your password</h1>
    <p style="margin:0 0 12px 0;font-size:14px;line-height:20px;">We received a request to reset your password. Use the code below to proceed:</p>
    <div style="margin:12px 0 12px 0;padding:14px 16px;background:#f3f4f6;border-radius:10px;text-align:center;">
        <span style="font-size:22px;letter-spacing:6px;font-weight:700;">{{ $code }}</span>
    </div>
    <p style="margin:0 0 8px 0;font-size:14px;line-height:20px;color:#374151;">This code expires in 10 minutes.</p>
    <p style="margin:0;font-size:13px;line-height:18px;color:#6b7280;">If you did not request a password reset, you can safely ignore this email.</p>
@endsection
