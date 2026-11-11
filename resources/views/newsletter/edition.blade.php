{{-- A published edition inside the public layout: the name linking back, the send date, the stored edition as sent
     (its inline-styled body), the neighbours and the subscribe teaser --}}
@extends('newsletter.layout')
@section('content')
    <p class="text-sm"><a href="{{ $overview }}" class="font-bold underline hover:no-underline">{{ $name }}</a>@if ($sentAt !== null) · <time datetime="{{ $sentAt->toIso8601String() }}">{{ $sentAt->format('j M Y') }}</time>@endif</p>
    <div class="mt-4 overflow-x-auto rounded-sm border border-gray-200 dark:border-dark-line">{!! $body !!}</div>
@if ($previous !== null || $next !== null)
    <nav class="mt-6 flex justify-between gap-4" aria-label="Editions">
        <span>@if ($previous !== null)<a href="{{ $previous['url'] }}" rel="prev" class="underline hover:no-underline">&larr; #{{ $previous['number'] }} {{ $previous['subject'] }}</a>@endif</span>
        <span class="text-right">@if ($next !== null)<a href="{{ $next['url'] }}" rel="next" class="underline hover:no-underline">#{{ $next['number'] }} {{ $next['subject'] }} &rarr;</a>@endif</span>
    </nav>
@endif
    <p class="mt-8 rounded-sm bg-gray-100 dark:bg-dark-surface px-4 py-3">Enjoyed this issue? <a href="{{ $overview }}?from=edition_{{ $number }}#subscribe" class="font-bold underline hover:no-underline">Subscribe</a></p>
@endsection
