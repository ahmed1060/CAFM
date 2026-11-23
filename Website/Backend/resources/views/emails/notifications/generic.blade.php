@php
    $emailTitle = is_array($notification->title)
        ? ($notification->title['en'] ?? reset($notification->title) ?? '')
        : $notification->title;
    $emailContent = is_array($notification->content)
        ? ($notification->content['en'] ?? reset($notification->content) ?? '')
        : $notification->content;
@endphp

@extends('emails.layout', [
    'title' => $emailTitle,
    'recipient_name' => $recipient_name ?? null,
    'lang' => 'en',
])

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:26px;">{{ $emailTitle }}</h1>
    @if($emailContent)
        <div style="font-size:14px;line-height:20px;color:#111827;">
            {{ $emailContent }}
        </div>
    @endif
@endsection

