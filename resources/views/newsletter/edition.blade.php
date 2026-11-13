{{-- A published edition inside the public layout: the name linking back, then the white box with the send date at its
     top right and the stored edition as sent (its inline-styled body), the neighbours and the subscribe teaser --}}
@extends('newsletter.layout')
@section('content')
    <p class="text-sm"><a href="{{ $overview }}" class="font-bold underline hover:no-underline">{{ $name }}</a></p>
    <div class="mt-4 overflow-x-auto rounded-sm border border-line bg-white ">
@if ($sentAt !== null)
        <p class="px-4 pt-3 text-right text-sm text-black/60 "><time datetime="{{ $sentAt->toIso8601String() }}">{{ $sentAt->format('M j, Y') }}</time></p>
@endif
        {!! $body !!}
    </div>
@if ($previous !== null || $next !== null)
    <nav class="mt-6 flex justify-between gap-4" aria-label="Editions">
        <span>@if ($previous !== null)<a href="{{ $previous['url'] }}" rel="prev" class="underline hover:no-underline">&larr; #{{ $previous['number'] }} {{ $previous['subject'] }}</a>@endif</span>
        <span class="text-right">@if ($next !== null)<a href="{{ $next['url'] }}" rel="next" class="underline hover:no-underline">#{{ $next['number'] }} {{ $next['subject'] }} &rarr;</a>@endif</span>
    </nav>
@endif
    <p class="mt-8 rounded-sm bg-hover px-4 py-3">Enjoyed this issue? <a href="{{ $overview }}?from=edition_{{ $number }}#subscribe" class="font-bold underline hover:no-underline">Subscribe</a></p>
@endsection
