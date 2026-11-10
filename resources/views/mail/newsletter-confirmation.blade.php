@extends('mail.layout')

@section('content')
<p style="margin: 0 0 16px;">{{ $sender }} would like to send you their newsletter <strong>{{ $title }}</strong> through {{ config('app.name') }}.</p>
<p style="margin: 0 0 16px;">To receive it, confirm your subscription:</p>
<p style="margin: 0 0 16px;"><a href="{{ $url }}" style="display: inline-block; padding: 8px 16px; border: 2px solid #d1d5db; border-radius: 4px; color: #374151; font-weight: bold; text-decoration: none;">Confirm subscription</a></p>
<p style="margin: 0 0 16px; color: #6b7280; font-size: 13px; word-break: break-all;">{{ $url }}</p>
<p style="margin: 0;">The link expires in {{ $days }} days. If you don't want this newsletter, ignore this email and you won't get anything.</p>
@endsection

@section('reason')
You're getting this email because {{ $sender }} added this address to their newsletter.
@endsection
