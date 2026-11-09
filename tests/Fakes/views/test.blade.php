@extends('mail.layout')

@section('content')
<p style="margin: 0 0 16px;">Use this link: <a href="{{ $url }}">Open</a></p>
@endsection

@section('reason', "You're getting this email because a test asked for it.")
