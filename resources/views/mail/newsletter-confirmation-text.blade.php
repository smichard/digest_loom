@extends('mail.layout-text')

@section('content')
{{ $sender }} would like to send you their newsletter "{{ $title }}" through {{ config('app.name') }}.

To receive it, confirm your subscription:

{{ $url }}

The link expires in {{ $days }} days. If you don't want this newsletter, ignore this email and you won't get anything.
@endsection

@section('reason')
You're getting this email because {{ $sender }} added this address to their newsletter.
@endsection
