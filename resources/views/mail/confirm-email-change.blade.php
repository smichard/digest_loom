@extends('mail.layout')

@section('content')
<p style="margin: 0 0 16px;">Confirm <strong>{{ $email }}</strong> as the email address of your account.</p>
<p style="margin: 0 0 16px;"><a href="{{ $url }}" style="display: inline-block; padding: 8px 16px; border: 2px solid #d1d5db; border-radius: 4px; color: #374151; font-weight: bold; text-decoration: none;">Confirm email address</a></p>
<p style="margin: 0 0 16px;">Open the link while you are signed in. It works once and expires in 24 hours. Until then your account keeps its current email.</p>
<p style="margin: 0;">If you didn't ask for this, ignore this email.</p>
@endsection

@section('reason', "You're getting this email because this address was entered in the Account menu of " . config('app.name') . '.')
