@extends('mail.layout-text')

@section('content')
@if ($signupPage !== null)
{{ __('Someone, hopefully you, asked on :page to subscribe this address to the newsletter ":title", sent through :app.', ['page' => $signupPage, 'title' => $title, 'app' => config('app.name')]) }}
@else
{{ __(':sender would like to send you their newsletter ":title" through :app.', ['sender' => $sender, 'title' => $title, 'app' => config('app.name')]) }}
@endif

{{ __('To receive it, confirm your subscription:') }}

{{ $url }}

{{ __("The link expires in :days days. If you don't want this newsletter, ignore this email and you won't get anything.", ['days' => $days]) }}
@endsection

@section('reason')
@if ($signupPage !== null)
{{ __("You're getting this email because this address was entered on the sign-up form of :title.", ['title' => $title]) }}
@else
{{ __("You're getting this email because :sender added this address to their newsletter.", ['sender' => $sender]) }}
@endif
@endsection
