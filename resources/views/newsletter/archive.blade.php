{{-- A newsletter's public overview page: name, description (escaped, line breaks kept), the sign-up block and the
     published editions, newest first --}}
@extends('newsletter.layout')
@section('content')
    <h1 class="font-heading text-3xl font-semibold break-words">{{ $name }}</h1>
@foreach ($introduction as $paragraph)
    <p class="mt-3">{!! nl2br(e($paragraph)) !!}</p>
@endforeach

    <section id="subscribe" class="mt-8" aria-labelledby="subscribe-heading">
        <h2 id="subscribe-heading" class="font-heading text-xl font-semibold">Subscribe</h2>
@include('newsletter.signup')
    </section>

    <section class="mt-10" aria-labelledby="editions-heading">
        <h2 id="editions-heading" class="font-heading text-xl font-semibold">Editions</h2>
@if ($editions->isEmpty())
        <p class="mt-3 text-muted ">No issues published yet — be there for the first one!</p>
@else
        <ul class="mt-3 divide-y divide-line border-y border-line ">
@foreach ($editions as $edition)
            <li class="py-3">
                <a href="{{ $edition['url'] }}" class="font-bold underline hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2">{{ $edition['subject'] }}</a>
                <div class="text-sm text-muted ">#{{ $edition['number'] }}@if ($edition['sent_at'] !== null) · <time datetime="{{ $edition['sent_at']->toIso8601String() }}">{{ $edition['sent_at']->format('j M Y') }}</time>@endif</div>
            </li>
@endforeach
        </ul>
@if ($newer !== null || $older !== null)
        <nav class="mt-4 flex justify-between" aria-label="Pages">
            <span>@if ($newer !== null)<a href="{{ $newer }}" rel="prev" class="font-bold underline hover:no-underline">&larr; Newer</a>@endif</span>
            <span>@if ($older !== null)<a href="{{ $older }}" rel="next" class="font-bold underline hover:no-underline">Older &rarr;</a>@endif</span>
        </nav>
@endif
@endif
    </section>
@endsection
