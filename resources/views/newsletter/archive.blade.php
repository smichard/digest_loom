{{-- A newsletter's public overview page: name, description (escaped, line breaks kept), the author block, the sign-up block and the
     published editions, newest first --}}
@extends('newsletter.layout')
@section('content')
    <h1 class="font-heading text-3xl font-semibold break-words">{{ $name }}</h1>
@foreach ($introduction as $paragraph)
    <p class="mt-3">{!! nl2br(e($paragraph)) !!}</p>
@endforeach
@if ($author !== null)

    <div class="mt-6 flex items-center gap-3">
@if ($author['picture'] !== null)
        <img src="{{ $author['picture'] }}" alt="{{ $author['name'] ?? $name }}" width="48" height="48" loading="lazy" class="h-12 w-12 shrink-0 rounded-full object-cover">
@endif
        <p>
@if ($author['name'] !== null)
            <span class="font-bold">{{ $author['name'] }}</span>
@endif
@if ($author['linkedin'] !== null)
            <a href="{{ $author['linkedin'] }}" target="_blank" rel="noopener" aria-label="LinkedIn" class="inline-flex size-11 items-center justify-center rounded-button align-middle hover:text-accent-text focus-visible:outline-2 focus-visible:outline-offset-2">@include('newsletter.partials.icon-linkedin')</a>
@endif
        </p>
    </div>
@endif

    <section id="subscribe" class="mt-8" aria-labelledby="subscribe-heading">
        <h2 id="subscribe-heading" class="font-heading text-xl font-semibold">Subscribe</h2>
@include('newsletter.signup')
    </section>

    <section class="mt-10" aria-labelledby="editions-heading">
        <h2 id="editions-heading" class="font-heading text-xl font-semibold">Editions</h2>
@if ($editions->isEmpty())
        <p class="mt-3 text-muted ">No issues published yet — be there for the first one!</p>
@else
@if ($gallery)
        <ul class="mt-4 grid gap-6 sm:grid-cols-2">
@foreach ($editions as $edition)
            <li class="overflow-hidden rounded-sm border border-line bg-surface">
                <a href="{{ $edition['url'] }}" class="group block h-full focus-visible:outline-2 focus-visible:outline-offset-2">
@if ($edition['picture'] !== null)
                    <img src="{{ $edition['picture'] }}" alt="" loading="lazy" class="block aspect-[3/2] w-full object-cover">
@else
@include('newsletter.partials.edition-placeholder')
@endif
                    <span class="block p-4">
                        <span class="block text-sm text-muted ">#{{ $edition['number'] }}@if ($edition['sent_at'] !== null) · <time datetime="{{ $edition['sent_at']->toIso8601String() }}">{{ $edition['sent_at']->format('j M Y') }}</time>@endif</span>
                        <span class="mt-1 block font-heading text-lg font-semibold break-words group-hover:underline">{{ $edition['subject'] }}</span>
                    </span>
                </a>
            </li>
@endforeach
        </ul>
@else
        <ul class="mt-3 divide-y divide-line border-y border-line ">
@foreach ($editions as $edition)
            <li class="py-3">
                <a href="{{ $edition['url'] }}" class="font-bold underline hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2">{{ $edition['subject'] }}</a>
                <div class="text-sm text-muted ">#{{ $edition['number'] }}@if ($edition['sent_at'] !== null) · <time datetime="{{ $edition['sent_at']->toIso8601String() }}">{{ $edition['sent_at']->format('j M Y') }}</time>@endif</div>
            </li>
@endforeach
        </ul>
@endif
@if ($newer !== null || $older !== null)
        <nav class="mt-4 flex justify-between" aria-label="Pages">
            <span>@if ($newer !== null)<a href="{{ $newer }}" rel="prev" class="font-bold underline hover:no-underline">&larr; Newer</a>@endif</span>
            <span>@if ($older !== null)<a href="{{ $older }}" rel="next" class="font-bold underline hover:no-underline">Older &rarr;</a>@endif</span>
        </nav>
@endif
@endif
    </section>
@endsection
