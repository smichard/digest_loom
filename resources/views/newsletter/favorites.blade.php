{{-- An account's public favorites page in the public layout: the heading, the author block with the feed's icon, and the
     starred articles newest first in the chosen layout ($layout: list, cards, two-column or grid; the grid is $wide, the full page
     width), paged with a numbered navigator ($pages: the window of links, null for a gap) --}}
@extends('newsletter.layout')
@section('content')
    <h1 class="font-heading text-3xl font-semibold">Recommended Reads</h1>
@include('newsletter.partials.author')

    <section class="mt-8" aria-label="Recommended Reads">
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
        <ul class="grid gap-6 {{ ['two-column' => 'sm:grid-cols-2', 'grid' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4'][$layout] ?? '' }}">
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
@if (count($pages) > 1)
        <nav class="mt-6 flex flex-wrap items-center justify-center gap-1" aria-label="Pages">
@if ($newer !== null)
            <a href="{{ $newer }}" rel="prev" class="inline-flex min-h-11 items-center rounded-button px-3 font-bold underline hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2">Previous</a>
@endif
@foreach ($pages as $link)
@if ($link === null)
            <span class="px-1 text-muted" aria-hidden="true">&hellip;</span>
@elseif ($link['current'])
            <span aria-current="page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-button bg-accent-soft px-2 font-bold">{{ $link['number'] }}</span>
@else
            <a href="{{ $link['url'] }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-button px-2 underline hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2">{{ $link['number'] }}</a>
@endif
@endforeach
@if ($older !== null)
            <a href="{{ $older }}" rel="next" class="inline-flex min-h-11 items-center rounded-button px-3 font-bold underline hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2">Next</a>
@endif
        </nav>
@endif
    </section>
@endsection
