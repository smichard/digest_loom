{{-- An account's public favorites page in the public layout: the heading, the author block with the feed's icon, and the
     starred articles newest first in the chosen layout ($layout: list, cards or two-column), 30 per page --}}
@extends('newsletter.layout')
@section('content')
    <h1 class="font-heading text-3xl font-semibold">Favorites</h1>
@include('newsletter.partials.author')

    <section class="mt-8" aria-label="Favorite articles">
@if ($articles === [])
        <p class="text-muted ">Nothing starred yet.</p>
@elseif ($layout === 'list')
        <ul class="divide-y divide-line border-y border-line ">
@foreach ($articles as $article)
            <li class="py-3">
                <a href="{{ $article['url'] }}" target="_blank" rel="noopener" class="font-bold underline hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 break-words">{{ $article['title'] }}</a>
                <div class="text-sm text-muted ">@if ($article['source'] !== ''){{ $article['source'] }} · @endif<time datetime="{{ $article['starred_at']->toIso8601String() }}">{{ $article['starred_at']->format('j M Y') }}</time></div>
            </li>
@endforeach
        </ul>
@else
        <ul class="grid gap-6 {{ $layout === 'two-column' ? 'sm:grid-cols-2' : '' }}">
@foreach ($articles as $article)
            <li class="overflow-hidden rounded-sm border border-line bg-surface">
                <a href="{{ $article['url'] }}" target="_blank" rel="noopener" class="group block h-full focus-visible:outline-2 focus-visible:outline-offset-2">
@if ($article['picture'] !== null)
                    <img src="{{ $article['picture'] }}" alt="" loading="lazy" class="block aspect-[3/2] w-full object-cover">
@else
@include('newsletter.partials.edition-placeholder')
@endif
                    <span class="block p-4">
                        <span class="block text-sm text-muted ">@if ($article['source'] !== ''){{ $article['source'] }} · @endif<time datetime="{{ $article['starred_at']->toIso8601String() }}">{{ $article['starred_at']->format('j M Y') }}</time></span>
                        <span class="mt-1 block font-heading text-lg font-semibold break-words group-hover:underline">{{ $article['title'] }}</span>
@if ($article['description'] !== '')
                        <span class="mt-2 block text-sm text-muted break-words">{{ $article['description'] }}</span>
@endif
                    </span>
                </a>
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
    </section>
@endsection
