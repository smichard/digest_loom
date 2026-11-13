@extends('mail.layout')

@section('content')
@if ($signupPage !== null)
<p style="margin: 0 0 16px;">{!! __('Someone, hopefully you, asked on :page to subscribe this address to the newsletter :title, sent through :app.', ['page' => '<a href="' . e($signupPage) . '" style="color: #374151; word-break: break-all;">' . e($signupPage) . '</a>', 'title' => '<strong>' . e($title) . '</strong>', 'app' => e(config('app.name'))]) !!}</p>
@else
<p style="margin: 0 0 16px;">{!! __(':sender would like to send you their newsletter :title through :app.', ['sender' => e($sender), 'title' => '<strong>' . e($title) . '</strong>', 'app' => e(config('app.name'))]) !!}</p>
@endif
<p style="margin: 0 0 16px;">{{ __('To receive it, confirm your subscription:') }}</p>
<p style="margin: 0 0 16px;"><a href="{{ $url }}" style="display: inline-block; padding: 8px 16px; border: 2px solid #d1d5db; border-radius: 4px; color: #374151; font-weight: bold; text-decoration: none;">{{ __('Confirm subscription') }}</a></p>
<p style="margin: 0 0 16px; color: #6b7280; font-size: 13px; word-break: break-all;">{{ $url }}</p>
<p style="margin: 0;">{{ __("The link expires in :days days. If you don't want this newsletter, ignore this email and you won't get anything.", ['days' => $days]) }}</p>
@endsection

@section('reason')
@if ($signupPage !== null)
{{ __("You're getting this email because this address was entered on the sign-up form of :title.", ['title' => $title]) }}
@else
{{ __("You're getting this email because :sender added this address to their newsletter.", ['sender' => $sender]) }}
@endif
@endsection
