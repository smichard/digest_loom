{{-- The author block of a public page: the picture, the name and the LinkedIn icon link, whichever are set, and the
     feed's RSS icon link when the page has a public feed ($feedUrl). Nothing without either. $name is the picture's
     fallback text --}}
@if ($author !== null || ($feedUrl ?? null) !== null)

    <div class="mt-6 flex items-center gap-3">
@if (($author['picture'] ?? null) !== null)
        <img src="{{ $author['picture'] }}" alt="{{ $author['name'] ?? $name }}" width="48" height="48" loading="lazy" class="h-12 w-12 shrink-0 rounded-full object-cover">
@endif
        <p class="flex flex-wrap items-center gap-x-1">
@if (($author['name'] ?? null) !== null)
            <span class="font-bold">{{ $author['name'] }}</span>
@endif
@if (($author['linkedin'] ?? null) !== null)
            <a href="{{ $author['linkedin'] }}" target="_blank" rel="noopener" aria-label="LinkedIn" class="inline-flex size-11 items-center justify-center rounded-button hover:text-accent-text focus-visible:outline-2 focus-visible:outline-offset-2">@include('newsletter.partials.icon-linkedin')</a>
@endif
@if (($feedUrl ?? null) !== null)
            {{-- Half the gap the two 44px touch targets leave, so the marks read as one group --}}
            <a href="{{ $feedUrl }}" target="_blank" rel="noopener" aria-label="RSS feed" class="inline-flex size-11 items-center justify-center rounded-button hover:text-accent-text focus-visible:outline-2 focus-visible:outline-offset-2 {{ ($author['linkedin'] ?? null) !== null ? '-ml-3' : '' }}">@include('newsletter.partials.icon-rss')</a>
@endif
        </p>
    </div>
@endif
