@extends('mail.layout-text')

@section('content')
Use this link & enjoy: {{ $url }}
@endsection

@section('reason', "You're getting this email because a test asked for it.")
