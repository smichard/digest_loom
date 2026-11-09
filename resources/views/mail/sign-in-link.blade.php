@extends('mail.layout')

@section('content')
<p style="margin: 0 0 16px;">Use this link to sign in to {{ config('app.name') }}:</p>
<p style="margin: 0 0 16px;"><a href="{{ $url }}" style="display: inline-block; padding: 8px 16px; border: 2px solid #d1d5db; border-radius: 4px; color: #374151; font-weight: bold; text-decoration: none;">Sign in</a></p>
<p style="margin: 0 0 16px; color: #6b7280; font-size: 13px; word-break: break-all;">{{ $url }}</p>
<p style="margin: 0;">The link works once and expires in {{ $minutes }} minutes. If you didn't ask for it, you can ignore this email.</p>
@endsection

@section('reason', "You're getting this email because someone asked for a sign-in link for this address.")
