@extends('mail.layout-text')

@section('content')
Use this link to sign in to {{ config('app.name') }}:

{{ $url }}

The link works once and expires in {{ $minutes }} minutes. If you didn't ask for it, you can ignore this email.
@endsection

@section('reason', "You're getting this email because someone asked for a sign-in link for this address.")
