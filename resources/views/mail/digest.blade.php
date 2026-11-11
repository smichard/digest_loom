@extends('mail.layout')

{{-- The summary is model output: escaped, never parsed for links --}}
@section('content')
<h1 style="margin: 0 0 20px; font-size: 20px;">{{ $name }}</h1>
@if ($summary !== null)
<p style="margin: 0 0 24px; padding: 12px 16px; background-color: #f9fafb; border-left: 3px solid #d1d5db; white-space: pre-line;">{{ $summary }}</p>
@endif
@foreach ($items as $item)
<div style="margin: 0 0 20px;">
    <p style="margin: 0; font-weight: bold;">@if ($item['url'] !== null)<a href="{{ $item['url'] }}" style="color: #111827;">{{ $item['title'] }}</a>@else{{ $item['title'] }}@endif</p>
    <p style="margin: 2px 0 0; color: #6b7280; font-size: 13px;">{{ $item['feed'] }} · {{ $item['date'] }}</p>
@if ($item['description'] !== '')
    <p style="margin: 4px 0 0; font-size: 14px;">{{ $item['description'] }}</p>
@endif
@if (($item['links'] ?? []) !== [])
    <p style="margin: 6px 0 0; font-size: 13px; color: #374151;">Links:</p>
    <ul style="margin: 2px 0 0; padding-left: 20px; font-size: 13px;">
@foreach ($item['links'] ?? [] as $link)
        <li style="margin: 0 0 2px;"><a href="{{ $link['url'] }}" style="color: #374151;">{{ \App\Posts\CustomLinks::displayLabel($link['url'], $link['label']) }}</a></li>
@endforeach
    </ul>
@endif
</div>
@endforeach
@if ($more > 0)
<p style="margin: 0 0 16px;"><a href="{{ $appUrl }}" style="color: #374151;">and {{ $more }} more</a></p>
@endif
<p style="margin: 24px 0 0;"><a href="{{ $appUrl }}" style="display: inline-block; padding: 8px 16px; border: 2px solid #d1d5db; border-radius: 4px; color: #374151; font-weight: bold; text-decoration: none;">Open {{ config('app.name') }}</a></p>
@endsection

@section('reason')
You're getting this email because you turned on the {{ $frequency }} digest “{{ $name }}”. <a href="{{ $settingsUrl }}" style="color: #6b7280;">Change it in the Digest menu</a> or <a href="{{ $unsubscribeUrl }}" style="color: #6b7280;">unsubscribe</a>.
@endsection
