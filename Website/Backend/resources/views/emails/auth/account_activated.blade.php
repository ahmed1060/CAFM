@extends('emails.layout', [
    'title' => 'Your account has been activated',
    'recipient_name' => $user->full_name ?: null,
    'lang' => 'en',
])

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:26px;">Your account has been activated</h1>
    <p style="margin:0 0 12px 0;font-size:14px;line-height:20px;">
        Your account is now active. Use the credentials below to sign in.
    </p>
    <p style="margin:0 0 8px 0;font-size:14px;line-height:20px;">
        <strong>Email:</strong> {{ $user->email }}
    </p>
    <p style="margin:0 0 16px 0;font-size:14px;line-height:20px;">
        <strong>Password:</strong> {{ $password }}
    </p>
    <p style="margin:16px 0;">
        <a href="{{ $loginUrl }}" style="display:inline-block;padding:10px 16px;background:#111827;color:#ffffff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600;">
            Sign in
        </a>
    </p>
    <p style="margin:0;font-size:13px;line-height:18px;color:#6b7280;">Please change your password after your first login.</p>
@endsection
