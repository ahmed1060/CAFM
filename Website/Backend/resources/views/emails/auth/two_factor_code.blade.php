@extends('emails.layout', [
    'title' => 'Verification code',
    'recipient_name' => $user->full_name ?: null,
    'lang' => 'en',
])

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:26px;">Verification code</h1>
    <p style="margin:0 0 12px 0;font-size:14px;line-height:20px;">Your verification code is:</p>
    <div style="margin:12px 0 12px 0;padding:14px 16px;background:#f3f4f6;border-radius:10px;text-align:center;">
        <span style="font-size:22px;letter-spacing:6px;font-weight:700;">{{ $code }}</span>
    </div>
    <p style="margin:0;font-size:14px;line-height:20px;color:#374151;">This code expires in 10 minutes.</p>
@endsection

