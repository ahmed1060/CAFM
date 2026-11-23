@extends('emails.layout', [
    'title' => 'Reset your password',
    'recipient_name' => $user->full_name ?: null,
    'lang' => 'en',
])

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:26px;">Reset your password</h1>
    <p style="margin:0 0 12px 0;font-size:14px;line-height:20px;">
        We received a request to reset your password. Click the button below to set a new password.
    </p>
    <p style="margin:16px 0;">
        <a href="{{ $resetUrl }}" style="display:inline-block;padding:10px 16px;background:#111827;color:#ffffff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600;">
            Set new password
        </a>
    </p>
    <p style="margin:0 0 8px 0;font-size:14px;line-height:20px;color:#374151;">This link expires in 15 minutes.</p>
    <p style="margin:0;font-size:13px;line-height:18px;color:#6b7280;">If you did not request a password reset, you can safely ignore this email.</p>
@endsection
