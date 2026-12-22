@extends('emails.layout', [
    'title' => 'Your account has been activated',
    'recipient_name' => $user->full_name ?: null,
    'lang' => 'en',
])

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:26px;">Your account has been activated</h1>
    <p style="margin:0 0 12px 0;font-size:14px;line-height:20px;">
        Your account is now active. Sign in with your email and the password you chose when you registered.
    </p>
    <p style="margin:0 0 8px 0;font-size:14px;line-height:20px;">
        <strong>Email:</strong> {{ $user->email }}
    </p>
    <p style="margin:16px 0;">
        <a href="{{ $loginUrl }}" style="display:inline-block;padding:10px 16px;background:#111827;color:#ffffff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600;">
            Sign in
        </a>
    </p>
    <p style="margin:0 0 8px 0;font-size:14px;line-height:20px;color:#374151;">
        Don't know your password? Set a new one here. This link works once and expires in 3 days.
    </p>
    <p style="margin:0 0 16px 0;">
        <a href="{{ $setPasswordUrl }}" style="display:inline-block;padding:10px 16px;background:#ffffff;color:#111827;text-decoration:none;border:1px solid #111827;border-radius:8px;font-size:14px;font-weight:600;">
            Set a new password
        </a>
    </p>
@endsection
